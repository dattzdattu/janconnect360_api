<?php
declare(strict_types=1);

namespace InfiJanConnect360;

/**
 * Parse scanned English electoral-roll PDFs in the three-column card layout.
 * PHP 8.1+, Poppler (pdfimages), ImageMagick 7 (magick), Tesseract 5 (eng).
 *
 * CLI: php ElectoralRollParser.php input.pdf output.csv
 * Laravel/Core PHP: (new ElectoralRollParser())->parse($privatePdfPath, $privateCsvPath);
 * Pass trusted local paths. Run imports in a restricted background worker with a
 * job timeout, private files and no external network access.
 *
 * The top-right EPIC is read independently of the card body. OCR agreement is a
 * review signal. Household points are evidence weights, not a probability.
 * Matching requires the same normalized house number. See the CSV evidence column.
 */
final class ElectoralRollParser
{
    private const WIDTH = 778;
    private const HEIGHT = 1100;
    private const HEADERS = [
        'Household_ID', 'Record_Number', 'Name', 'Relationship_Type', 'Related_Person_Name',
        'House_Number', 'Age', 'Gender', 'EPIC_ID', 'EPIC_Uniqueness',
        'Household_Match_Percent', 'Household_Match_Record', 'Household_Match_Evidence',
        'Household_Status', 'Roll_Status', 'Roll_Marker', 'Section', 'PDF_Page',
        'OCR_Review', 'Suggested_Household_ID', 'Suggested_Household_Match_Percent',
        'Suggested_Household_Match_Record', 'Suggested_Household_Evidence',
    ];
    private const BOXES = [
        'body' => [5, 23, 182, 86],
        'epic' => [173, 5, 241, 19],
        'serial' => [5, 6, 81, 18],
        'marker' => [7, 6, 21, 18],
        'header' => [5, 1, 580, 32],
    ];

    public function parse(string $pdf, string $csv): array
    {
        $source = realpath($pdf);
        if ($source === false || !is_file($source) || filesize($source) > 60 * 1024 * 1024
            || file_get_contents($source, false, null, 0, 5) !== '%PDF-') {
            throw new \InvalidArgumentException('A readable PDF up to 60 MiB is required.');
        }
        if (file_exists($csv)) {
            throw new \InvalidArgumentException('Choose a new CSV output path.');
        }
        $dir = sys_get_temp_dir() . '/electoral-ocr-' . bin2hex(random_bytes(10));
        if (!mkdir($dir, 0700)) {
            throw new \RuntimeException('Unable to create private OCR scratch space.');
        }

        try {
            $this->run(['pdfimages', '-l', '201', '-png', $source, "$dir/page"]);
            $pages = glob("$dir/page-*.png");
            if ($pages === false || $pages === [] || count($pages) > 200) {
                throw new \RuntimeException('Use a scanned PDF with one page image per page, up to 200 pages.');
            }
            sort($pages, SORT_STRING);
            $records = [];
            foreach ($pages as $pageIndex => $file) {
                foreach ($this->page($dir, $file, $pageIndex + 1) as $record) {
                    $records[] = $record;
                }
            }
            if ($records === []) {
                throw new \RuntimeException('No readable electoral cards found in the expected three-column layout.');
            }
            $this->chooseEpics($records);
            self::group($records);
            self::suggestHouseholds($records);
            $this->writeCsv($csv, $records);
            return ['rows' => count($records),
                'duplicate_rows' => count(array_filter($records, fn ($row) => $row['EPIC_Uniqueness'] === 'Duplicate')),
                'missing_epics' => count(array_filter($records, fn ($row) => $row['EPIC_ID'] === ''))];
        } finally {
            foreach (glob("$dir/*") ?: [] as $file) {
                unlink($file);
            }
            rmdir($dir);
        }
    }

    private function page(string $dir, string $path, int $page): array
    {
        $pgm = $this->run(['magick', $path, '-colorspace', 'Gray', '-depth', '8', 'pgm:-']);
        if (!preg_match('/^P5\s+(\d+)\s+(\d+)\s+255\r?\n/', $pgm, $header)) {
            throw new \RuntimeException('Could not decode the page raster.');
        }
        $width = (int) $header[1];
        $height = (int) $header[2];
        if (abs($width / $height - self::WIDTH / self::HEIGHT) > 0.025) {
            return [];
        }
        $pixels = substr($pgm, strlen($header[0]));
        $xScale = $width / self::WIDTH;
        $yScale = $height / self::HEIGHT;
        $slots = [];
        for ($slot = 0; $slot < 30; $slot++) {
            $x = 18 + 249 * ($slot % 3);
            $y = 34 + 104 * intdiv($slot, 3);
            for ($delta = -5; $delta <= 5; $delta++) {
                $offset = (int) round(($y + $delta) * $yScale) * $width;
                $dark = 0;
                for ($dx = 10; $dx < 230; $dx += 3) {
                    if (ord($pixels[$offset + (int) round(($x + $dx) * $xScale)]) < 150) {
                        $dark++;
                    }
                }
                if ($dark >= 43) {
                    $slots[$slot] = [$x, $y];
                    break;
                }
            }
        }
        if ($slots === []) {
            return [];
        }

        $serial = $this->ocr($dir, $pixels, $width, $xScale, $yScale, $slots, 'serial', 4, false, '0123456789');
        $body = $this->ocr($dir, $pixels, $width, $xScale, $yScale, $slots, 'body', 3, false);
        $bodyAlt = $this->ocr($dir, $pixels, $width, $xScale, $yScale, $slots, 'body', 3, true);
        $anchors = [];
        foreach ($slots as $slot => [$x, $y]) {
            $value = implode('', $serial[$slot] ?? []);
            if (preg_match('/^\d{1,5}$/D', $value) && (int) $value > $slot) {
                $base = (int) $value - $slot;
                $anchors[$base] = ($anchors[$base] ?? 0) + 1;
            }
        }
        arsort($anchors);
        $base = array_key_first($anchors);
        if ($base === null || $anchors[$base] < min(2, count($slots))) {
            return [];
        }
        $top = $this->ocr($dir, $pixels, $width, $xScale, $yScale, [[0,0]], 'header', 2, false);
        $heading = implode(' ', $top[0] ?? []);
        $section = preg_match('/Section\s+(?:No\.?\s+and\s+Name)?\s*[:\s]*([0-9]+)/i', $heading, $m) ? $m[1] : '';
        $addition = preg_match('/List\s+of\s+Additions/i', $heading) === 1;
        $markerSlots = array_filter($slots, function (array $xy) use ($pixels, $width, $xScale, $yScale): bool {
            [$x, $y] = $xy;
            $dark = 0;
            for ($row = (int) round(($y + 7) * $yScale); $row < (int) round(($y + 17) * $yScale); $row++) {
                for ($col = (int) round(($x + 7) * $xScale); $col < (int) round(($x + 20) * $xScale); $col++) {
                    $dark += (int) (ord($pixels[$row * $width + $col]) < 145);
                }
            }
            return $dark >= 6;
        });
        $markers = $markerSlots === [] ? [] : $this->ocr(
            $dir, $pixels, $width, $xScale, $yScale, $markerSlots, 'marker', 5, false, 'ESRMQD#'
        );
        $epics = [];
        foreach ([[4,false],[4,true],[5,false],[6,false],[3,false],[5,true]] as [$zoom, $binary]) {
            $epics[] = $this->ocr($dir, $pixels, $width, $xScale, $yScale, $slots, 'epic', $zoom, $binary);
        }

        $results = [];
        foreach ($slots as $slot => $xy) {
            $lines = $body[$slot] ?? [];
            $alternate = $bodyAlt[$slot] ?? [];
            if ($lines === [] && $alternate === []) {
                continue;
            }
            $fields = $this->bodyFields($lines);
            $second = $this->bodyFields($alternate);
            $review = [];
            foreach ($fields as $key => $value) {
                if ($value === '') {
                    $fields[$key] = $second[$key];
                }
                if ($fields[$key] === '' || ($second[$key] !== '' && self::key((string) $second[$key]) !== self::key((string) $fields[$key]))) {
                    $review[] = $key;
                }
            }
            $number = (int) $base + $slot;
            if (implode('', $serial[$slot] ?? []) !== (string) $number) {
                $review[] = 'serial_sequence_inferred';
            }
            $marker = strtoupper(trim(implode('', $markers[$slot] ?? [])));
            $status = $addition ? 'Supplement addition' : 'Mother roll';
            if (isset($markerSlots[$slot])) {
                if (in_array($marker, ['E','S','R','M','Q','D'], true)) {
                    $status = 'Deleted';
                    $review[] = 'deletion_overlay';
                } elseif ($marker === '#') {
                    $status = 'Modified';
                } else {
                    $status = 'Review printed marker';
                    $review[] = 'roll_marker';
                }
            }
            $results[] = $fields + [
                'Record_Number' => $number, 'Roll_Status' => $status, 'Roll_Marker' => $marker,
                'Section' => $section, 'PDF_Page' => $page, '_review' => $review,
                '_epic' => array_map(fn ($read) => implode('', $read[$slot] ?? []), $epics),
            ];
        }
        return $results;
    }

    private function ocr(
        string $dir, string $pixels, int $width, float $xs, float $ys, array $points,
        string $kind, int $zoom, bool $binary, string $whitelist = ''
    ): array {
        [$left,$top,$right,$bottom] = self::BOXES[$kind];
        $cropWidth = (int) round(($right-$left)*$xs);
        $cropHeight = (int) round(($bottom-$top)*$ys);
        $pad = 12;
        $slotHeight = $cropHeight + $pad;
        $keys = array_keys($points);
        $data = '';
        foreach ($points as [$x,$y]) {
            $ix = (int) round(($x+$left)*$xs);
            $iy = (int) round(($y+$top)*$ys);
            $data .= str_repeat("\xff", ($cropWidth+12)*6);
            for ($row=0; $row<$cropHeight; $row++) {
                $data .= str_repeat("\xff",6) . substr($pixels, ($iy+$row)*$width+$ix, $cropWidth)
                    . str_repeat("\xff",6);
            }
            $data .= str_repeat("\xff", ($cropWidth+12)*6);
        }
        $canvas = "P5\n".($cropWidth+12).' '.(count($keys)*$slotHeight)."\n255\n".$data;
        $resize = (int) round(100 * $zoom / $ys);
        $png = $this->run(['magick','pgm:-','-filter','Cubic','-resize',$resize.'%',
            ...($binary ? ['-threshold','49%'] : ['-contrast']), 'png:-'], $canvas);
        $command = ['tesseract','stdin','stdout','-l','eng','--psm','6'];
        if ($whitelist !== '') {
            array_push($command, '-c', 'tessedit_char_whitelist='.$whitelist);
        }
        $tsv = $this->run([...$command,'tsv'], $png);
        $lines = [];
        foreach (explode("\n", $tsv) as $row) {
            $cols = explode("\t", rtrim($row,"\r"), 12);
            if (count($cols) !== 12 || $cols[0] !== '5' || $cols[11] === '') {
                continue;
            }
            $offset = min(count($keys)-1, (int) floor((int) $cols[7]/($slotHeight*$resize/100)));
            $key = implode(':', array_slice($cols, 2, 3));
            $lines[$keys[$offset]][$key][] = $cols[11];
        }
        return array_map(fn ($row) => array_values(array_map(fn ($words) => implode(' ', $words), $row)), $lines);
    }

    private function bodyFields(array $lines): array
    {
        $fields = array_fill_keys(['Name','Relationship_Type','Related_Person_Name','House_Number','Age','Gender'],'');
        $target = '';
        foreach ($lines as $line) {
            if (preg_match('/^\s*N[aouce][mrn][eoa]?[\s:;!?=+|.]+(.*)$/iu', $line, $m)) {
                $target = 'Name';
            } elseif (preg_match('/^\s*H[ooc]u?s[eo]\s+N[a-z]{2,7}[\s:;!?=+|.$~]*(.*)$/iu', $line, $m)) {
                $target = 'House_Number';
            } elseif (preg_match('/^\s*(F[aeo]th\w*|H[ui][sah]\w*|M[oae]th\w*|Oth\w*|Gua\w*)[\x27’\s]*(?:N\w+)?[\s:;!?=+|.]+(.*)$/iu', $line, $related)) {
                $target = 'Related_Person_Name';
                $fields['Relationship_Type'] = ['f'=>'Father','h'=>'Husband','m'=>'Mother','o'=>'Other','g'=>'Guardian'][strtolower($related[1][0])];
                $m = [$related[0],$related[2]];
            } elseif (preg_match('/^\s*A[gqc][eo]\b/iu', $line)) {
                $target = '';
                if (preg_match('/^\s*A[gqc][eo]\s*[:;!?=+|.$~>]*\s*(\d{2,3})/iu', $line, $age) && (int) $age[1] >= 18 && (int) $age[1] <= 125) {
                    $fields['Age'] = (int) $age[1];
                }
                if (preg_match('/\b(?:Fem\w*|Fam\w*|Fan\w*|Fer\w*)\s*$/iu', $line)) {
                    $fields['Gender'] = 'Female';
                } elseif (preg_match('/\b(?:Mal[aeos]|maie|mole|vale)\s*$/iu', $line)) {
                    $fields['Gender'] = 'Male';
                } elseif (stripos($line, 'third') !== false) {
                    $fields['Gender'] = 'Third gender';
                }
                continue;
            } else {
                if ($target !== '' && !preg_match('/\b(?:Photo|Available)\b/i', $line)) {
                    $fields[$target] = trim($fields[$target].' '.$line);
                }
                continue;
            }
            $fields[$target] = trim($m[1], " \t:;!?=+|");
        }
        return $fields;
    }

    private static function epicOptions(string $text): array
    {
        $raw = preg_replace('/[^A-Z0-9]/','',strtoupper($text));
        if (strlen($raw)<8 || strlen($raw)>12) {
            return [];
        }
        $digits = strtr(substr($raw,-7),'OQDILTSBGZ','0001115862');
        if (!ctype_digit($digits)) {
            return [];
        }
        $prefix = strtr(substr($raw,0,-7),'1705862','ITOSBGZ');
        $out = [];
        if (strlen($prefix) === 3 && ctype_alpha($prefix)) {
            $out[] = $prefix.$digits;
        }
        if (in_array($prefix,['IT','ITT','II','III','IIT','IIIT','ITTT'],true)) {
            $out[] = 'IIT'.$digits;
        }
        if (strlen($prefix) === 4 && str_contains('OQ',$prefix[3]) && ctype_alpha($prefix)) {
            $out[] = substr($prefix,0,3).$digits;
        }
        return array_values(array_unique($out));
    }

    private function chooseEpics(array &$records): void
    {
        $prefixes = [];
        foreach ($records as &$r) {
            $scores = [];
            foreach ($r['_epic'] as $read) {
                foreach (self::epicOptions($read) as $i => $option) {
                    $scores[$option] = ($scores[$option] ?? 0) + ($i === 0 ? 1 : .85);
                }
            }
            $r['_scores'] = $scores;
            foreach ($scores as $id => $score) {
                $prefix = substr($id,0,3);
                if ($score >= 2) {
                    $prefixes[$prefix] = ($prefixes[$prefix] ?? 0) + 1;
                }
            }
        }
        unset($r);
        foreach ($records as &$r) {
            $scores = $r['_scores'];
            $ids = array_keys($scores);
            $scoreOf = fn ($id) => $scores[$id] + min(.9, ($prefixes[substr($id,0,3)] ?? 0) * .012);
            usort($ids, fn ($a,$b) => ($scoreOf($b) <=> $scoreOf($a)) ?: strcmp($a,$b));
            $r['EPIC_ID'] = $ids[0] ?? '';
            if ($ids === [] || $scores[$ids[0]] < 3 || (isset($ids[1]) && $scores[$ids[0]]-$scores[$ids[1]] < 1.35)) {
                $r['_review'][] = 'epic_ocr';
            }
            $r['OCR_Review'] = implode('; ',array_unique($r['_review']));
        }
        unset($r);
    }

    private static function key(string $text): string
    {
        return strtolower(preg_replace('/[^\p{L}\p{N}]/u','',$text) ?? '');
    }

    private static function address(string $text): string
    {
        $text = trim(strtolower($text));
        $text = preg_replace('/^(?:house\s*(?:number|no\.?|#)|h\.?\s*no\.?)[\s:.,-]*/i','',$text) ?? '';
        if (in_array($text,['','-','na','n/a','nil','unknown','0'],true)) {
            return '';
        }
        // Preserve unit and slash distinctions. Trim spacing around separators.
        $text = preg_replace('/\s*([\/.-])\s*/u','$1',$text) ?? '';
        return preg_replace('/\s+/u',' ',$text) ?? '';
    }

    private static function surname(string $name): string
    {
        $words = preg_split('/\s+/u',trim($name)) ?: [];
        $last = self::key((string) end($words));
        return strlen($last) < 3 ? '' : $last;
    }

    private static function evidence(array $a, array $b): array
    {
        $score = 55;
        $why = ['same house number +55'];
        $an = self::key($a['Name']);
        $bn = self::key($b['Name']);
        $ar = self::key($a['Related_Person_Name']);
        $br = self::key($b['Related_Person_Name']);
        $related = ($ar !== '' && ($ar === $br || $ar === $bn)) || ($br !== '' && $br === $an);
        if ($related) {
            $score += 30;
            $why[] = 'matching related person +30';
        } else {
            foreach ([[$ar,$br],[$ar,$bn],[$br,$an]] as [$x,$y]) {
                if (strlen($x) >= 8 && strlen($y) >= 8 && levenshtein($x,$y) <= 1) {
                    $score += 20;
                    $why[] = 'near match on related person +20';
                    break;
                }
            }
        }
        if (($surname = self::surname($a['Name'])) !== '' && $surname === self::surname($b['Name'])) {
            $score += 10;
            $why[] = 'same surname +10';
        }
        if ($a['Section'] !== '' && $a['Section'] === $b['Section']) {
            $score += 5;
            $why[] = 'same section +5';
        }
        return [$score,implode('; ',$why)];
    }

    public static function group(array &$records): void
    {
        $buckets = [];
        $ids = [];
        $parent = [];
        $best = [];
        foreach ($records as $i => $row) {
            $parent[$i] = $i;
            $address = self::address($row['House_Number']);
            if ($address !== '') {
                $buckets[$address][] = $i;
            }
            if ($row['EPIC_ID'] !== '') {
                $ids[$row['EPIC_ID']] = ($ids[$row['EPIC_ID']] ?? 0) + 1;
            }
        }
        $root = static function (int $i) use (&$parent): int {
            while ($parent[$i] !== $i) {
                $i = $parent[$i];
            }
            return $i;
        };
        foreach ($buckets as $indexes) {
            foreach ($indexes as $position => $i) {
                for ($jpos = $position+1; $jpos < count($indexes); $jpos++) {
                    $j = $indexes[$jpos];
                    [$score,$reason] = self::evidence($records[$i],$records[$j]);
                    foreach ([[$i,$j],[$j,$i]] as [$a,$b]) {
                        if ($score > ($best[$a][0] ?? 0)) {
                            $best[$a] = [$score,$records[$b]['Record_Number'],$reason];
                        }
                    }
                    if ($score >= 70) {
                        $parent[$root($j)] = $root($i);
                    }
                }
            }
        }
        $groups = [];
        foreach ($records as $i => $r) {
            $groups[$root($i)][] = $i;
        }
        uasort($groups, function ($a,$b) use ($records) {
            return strnatcasecmp(self::address($records[$a[0]]['House_Number']),self::address($records[$b[0]]['House_Number']))
                ?: ($records[$a[0]]['Record_Number'] <=> $records[$b[0]]['Record_Number']);
        });
        $ordered = [];
        $groupNumber = 0;
        foreach ($groups as $group) {
            usort($group, fn ($a,$b) => ($records[$a]['Record_Number'] <=> $records[$b]['Record_Number'])
                ?: ($records[$a]['PDF_Page'] <=> $records[$b]['PDF_Page']));
            $household = sprintf('HH-%04d',++$groupNumber);
            foreach ($group as $i) {
                $r = $records[$i];
                $r['Household_ID'] = $household;
                [$r['Household_Match_Percent'],$r['Household_Match_Record'],$r['Household_Match_Evidence']]
                    = $best[$i] ?? ['', '', 'No candidate with the same normalized house number'];
                $r['Household_Status'] = count($group)>1 ? 'Proposed household'
                    : (isset($best[$i]) ? 'Possible link - review' : 'Single record');
                $r['EPIC_Uniqueness'] = $r['EPIC_ID'] === '' ? 'Missing'
                    : ($ids[$r['EPIC_ID']]>1 ? 'Duplicate' : 'Unique');
                $ordered[] = $r;
            }
        }
        $records = $ordered;
    }

    /**
     * Append proposed links between existing households. The original grouping,
     * matching score, sort order and identifiers are never rewritten here.
     * Scope input to one polling part before calling on a combined export.
     */
    public static function suggestHouseholds(array &$records): void
    {
        $members = [];
        $roots = [];
        $premises = [];
        $addresses = [];
        $byNumber = [];
        foreach ($records as $i => &$record) {
            $record['Suggested_Household_ID'] = '';
            $record['Suggested_Household_Match_Percent'] = '';
            $record['Suggested_Household_Match_Record'] = '';
            $record['Suggested_Household_Evidence'] = '';
            $original = $record['Household_ID'];
            $members[$original][] = $i;
            $roots[$original] = $original;
            if ($record['Roll_Status'] === 'Deleted') {
                continue;
            }
            $address = self::address($record['House_Number']);
            if (!preg_match('/^([0-9]+)(?:[ .-]+([\p{L}][\p{L} .\x{2019}\x27-]*))?$/uD', $address, $parts)) {
                continue;
            }
            $name = trim($parts[2] ?? '');
            $premise = self::key($name);
            // Do not treat unit letters or descriptors as named premises.
            if ($name !== '' && (strlen($premise) < 4 || preg_match('/\b(?:flat|floor|unit|room|shop|block|wing|apartment|apt|annex)\b/i', $name))) {
                continue;
            }
            if ($premise !== '') {
                $premises[$original][$premise] = true;
            }
            $addresses[$i] = [$address, $premise];
            $byNumber[$parts[1]][] = $i;
        }
        unset($record);

        $find = static function (string $id) use (&$roots): string {
            while ($roots[$id] !== $id) {
                $id = $roots[$id];
            }
            return $id;
        };
        $edges = [];
        foreach ($byNumber as $indexes) {
            foreach ($indexes as $position => $i) {
                $a = $records[$i];
                for ($offset = $position + 1, $limit = count($indexes); $offset < $limit; $offset++) {
                    $j = $indexes[$offset];
                    $b = $records[$j];
                    if ($a['Household_ID'] === $b['Household_ID'] || $addresses[$i][0] === $addresses[$j][0]
                        || !self::compatiblePremises($addresses[$i][1], $addresses[$j][1])) {
                        continue;
                    }
                    [$score, $reason] = self::suggestionEvidence($a, $b, $addresses[$i][1], $addresses[$j][1]);
                    if ($score >= 75) {
                        $edges[] = [$i, $j, $score, $reason];
                    }
                }
            }
        }
        usort($edges, static fn ($a, $b) => ($b[2] <=> $a[2]) ?: ($a[0] <=> $b[0]) ?: ($a[1] <=> $b[1]));
        $accepted = [];
        foreach ($edges as [$i, $j, $score, $reason]) {
            $left = $find($records[$i]['Household_ID']);
            $right = $find($records[$j]['Household_ID']);
            if ($left !== $right) {
                $leftNames = $premises[$left] ?? [];
                $rightNames = $premises[$right] ?? [];
                foreach (array_keys($leftNames) as $a) {
                    foreach (array_keys($rightNames) as $b) {
                        if (!self::compatiblePremises($a, $b)) {
                            continue 3;
                        }
                    }
                }
                $roots[$right] = $left;
                $premises[$left] = $leftNames + $rightNames;
            }
            $accepted[$i] ??= [$score, $j, $reason];
            $accepted[$j] ??= [$score, $i, $reason];
        }

        $components = [];
        foreach (array_keys($members) as $id) {
            $components[$find($id)][] = $id;
        }
        foreach ($components as $groupIds) {
            if (count($groupIds) < 2) {
                continue;
            }
            usort($groupIds, static fn ($a, $b) => (count($members[$b]) <=> count($members[$a])) ?: strcmp($a, $b));
            $suggested = $groupIds[0];
            foreach ($groupIds as $id) {
                foreach ($members[$id] as $i) {
                    if ($records[$i]['Roll_Status'] === 'Deleted') {
                        continue;
                    }
                    $match = $accepted[$i] ?? null;
                    if ($match === null) {
                        foreach ($members[$id] as $linked) {
                            if (!isset($accepted[$linked])) {
                                continue;
                            }
                            [$local, $localReason] = self::evidence($records[$i], $records[$linked]);
                            if ($local < 70) {
                                continue;
                            }
                            [$remote, $other, $remoteReason] = $accepted[$linked];
                            $score = min($local, $remote);
                            if ($match === null || $score > $match[0]) {
                                $via = $records[$linked]['Record_Number'];
                                $match = [$score, $other, "via same household record $via ($local): $localReason; cross-household link ($remote): $remoteReason"];
                            }
                        }
                    }
                    $records[$i]['Suggested_Household_ID'] = $suggested;
                    if ($match !== null) {
                        [$records[$i]['Suggested_Household_Match_Percent'], $other, $records[$i]['Suggested_Household_Evidence']] = $match;
                        $records[$i]['Suggested_Household_Match_Record'] = $records[$other]['Record_Number'];
                    } else {
                        $records[$i]['Suggested_Household_Evidence'] = 'Via existing household group; no qualifying direct pair for this record';
                    }
                }
            }
        }
    }

    private static function compatiblePremises(string $a, string $b): bool
    {
        return $a === '' || $b === '' || $a === $b
            || (min(strlen($a), strlen($b)) >= 6 && levenshtein($a, $b) === 1);
    }

    private static function suggestionEvidence(array $a, array $b, string $aPremise, string $bPremise): array
    {
        $pairs = [
            [$a['Related_Person_Name'], $b['Related_Person_Name']],
            [$a['Related_Person_Name'], $b['Name']],
            [$b['Related_Person_Name'], $a['Name']],
        ];
        $relationship = 0;
        foreach ($pairs as [$left, $right]) {
            $leftKey = self::key($left);
            $rightKey = self::key($right);
            // Require a multi-word name on both sides of a relaxed address match.
            if (!preg_match('/\p{L}\s+\p{L}/u', trim($left))
                || !preg_match('/\p{L}\s+\p{L}/u', trim($right))
                || min(strlen($leftKey), strlen($rightKey)) < 8) {
                continue;
            }
            if ($leftKey === $rightKey) {
                $relationship = 35;
                break;
            }
            if (str_replace('ee', 'i', $leftKey) === str_replace('ee', 'i', $rightKey)) {
                $relationship = 30;
            }
        }
        if ($relationship === 0) {
            return [0, ''];
        }
        $score = 45 + $relationship;
        $why = ['same base house number +45',
            $relationship === 35 ? 'matching related person +35' : 'related name with spelling variant +30'];
        if ($aPremise !== '' && $bPremise !== '') {
            $points = $aPremise === $bPremise ? 5 : 3;
            $score += $points;
            $why[] = ($points === 5 ? 'same premises name +' : 'one-character premises difference +') . $points;
        }
        if (($surname = self::surname($a['Name'])) !== '' && $surname === self::surname($b['Name'])) {
            $score += 10;
            $why[] = 'same surname +10';
        }
        if ($a['Section'] !== '' && $a['Section'] === $b['Section']) {
            $score += 5;
            $why[] = 'same section +5';
        }
        return [$score, implode('; ', $why)];
    }

    private function writeCsv(string $path, array $records): void
    {
        $handle = fopen($path, 'xb');
        if ($handle === false) {
            throw new \RuntimeException('Unable to create CSV output.');
        }
        try {
            if (fwrite($handle, "\xef\xbb\xbf") !== 3 || fputcsv($handle,self::HEADERS,',','"','') === false) {
                throw new \RuntimeException('Writing the CSV header failed.');
            }
            foreach ($records as $r) {
                $cells = array_map(static function ($k) use ($r) {
                    $field = $r[$k] ?? '';
                    return is_string($field) && preg_match('/^[\s]*[=+@-]|^[\t\r\n]/',$field)
                        ? "'".$field : $field;
                },self::HEADERS);
                if (fputcsv($handle,$cells,',','"','') === false) {
                    throw new \RuntimeException('Writing a CSV record failed.');
                }
            }
        } catch (\Throwable $e) {
            fclose($handle);
            unlink($path);
            throw $e;
        }
        fclose($handle);
    }

    private function run(array $args, ?string $input = null): string
    {
        // Temp streams prevent a child's stderr or stdout from blocking on pipe capacity.
        $stdin = tmpfile();
        $stderr = tmpfile();
        if ($stdin === false || $stderr === false) {
            throw new \RuntimeException('Unable to allocate OCR process streams.');
        }
        try {
            if ($input !== null && fwrite($stdin,$input) !== strlen($input)) {
                throw new \RuntimeException('Unable to write OCR process input.');
            }
            rewind($stdin);
            $process = proc_open($args,[$stdin,['pipe','w'],$stderr],$pipes);
            if (!is_resource($process)) {
                throw new \RuntimeException('Unable to start '.$args[0].'.');
            }
            $output = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            $status = proc_close($process);
            if ($status !== 0 || $output === false) {
                throw new \RuntimeException($args[0].' failed with exit code '.$status.'. Check tool installation and input layout.');
            }
            return $output;
        } finally {
            fclose($stdin);
            fclose($stderr);
        }
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    if ($argc !== 3) {
        fwrite(STDERR, "Usage: php ElectoralRollParser.php input.pdf output.csv\n");
        exit(2);
    }
    try {
        $summary = (new ElectoralRollParser())->parse($argv[1],$argv[2]);
        fwrite(STDOUT,json_encode($summary,JSON_THROW_ON_ERROR)."\n");
        exit($summary['duplicate_rows'] > 0 || $summary['missing_epics'] > 0 ? 3 : 0);
    } catch (\Throwable $error) {
        fwrite(STDERR,$error->getMessage()."\n");
        exit(1);
    }
}
