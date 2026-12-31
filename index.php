<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>InfiJanConnect360</title>
<script src="frontend/assets/js/auth.js?v=20261230a" data-base="" data-public="1"></script>
</head>
<body>
<script>
(function () {
  var token = JanAuth.getToken();
  var user = JanAuth.getUser();
  var grants = JanAuth.getGrants();
  if (!token || !user) {
    location.href = 'login.php';
  } else {
    location.href = JanAuth.getHomeUrl(grants);
  }
})();
</script>
</body>
</html>

