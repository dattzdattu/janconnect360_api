/* language.js - 6-language selector & UI translations (en, hi, mr, kok, kn, tcy) */
window.JanLang = (function () {
  'use strict';

  var LOCALE_KEY = 'ijc_locale';
  var LANGUAGES = {
    en: 'English',
    hi: 'हिन्दी',
    mr: 'मराठी',
    kok: 'कोंकणी',
    kn: 'ಕನ್ನಡ',
    tcy: 'ತುಳು'
  };

  var STRINGS = {
    'Sign in': { hi: 'साइन इन करें', mr: 'साइन इन करा', kok: 'सायन इन करात', kn: 'ಸೈನ್ ಇನ್ ಮಾಡಿ', tcy: 'ಸೈನ್ ಇನ್ ಮಲ್ಪುಲೆ' },
    'Sign out': { hi: 'साइन आउट करें', mr: 'साइन आउट करा', kok: 'सायन आउट करात', kn: 'ಸೈನ್ ಔಟ್ ಮಾಡಿ', tcy: 'ಸೈನ್ ಔಟ್ ಮಲ್ಪುಲೆ' },
    'Workspace': { hi: 'कार्यक्षेत्र', mr: 'कार्यक्षेत्र', kok: 'कामाची सुवात', kn: 'ಕಾರ್ಯಕ್ಷೇತ್ರ', tcy: 'ಕೆಲಸದ ಜಾಗ' },
    'Email': { hi: 'ईमेल', mr: 'ईमेल', kok: 'ईमेल', kn: 'ಇಮೇಲ್', tcy: 'ಇಮೇಲ್' },
    'Password': { hi: 'पासवर्ड', mr: 'संकेतशब्द', kok: 'पासवर्ड', kn: 'ಗುಪ್ತಪದ', tcy: 'ಪಾಸ್‌ವರ್ಡ್' },
    'Dashboard': { hi: 'डैशबोर्ड', mr: 'डॅशबोर्ड', kok: 'डॅशबोर्ड', kn: 'ಡ್ಯಾಶ್‌ಬೋರ್ಡ್', tcy: 'ಡ್ಯಾಶ್‌ಬೋರ್ಡ್' }
  };

  function getLocale() {
    var val = localStorage.getItem(LOCALE_KEY) || 'en';
    return LANGUAGES[val] ? val : 'en';
  }

  function setLocale(code) {
    if (!LANGUAGES[code]) code = 'en';
    localStorage.setItem(LOCALE_KEY, code);
    document.documentElement.lang = code;
    applyTranslations();
  }

  function t(key) {
    var loc = getLocale();
    if (loc === 'en') return key;
    return (STRINGS[key] && STRINGS[key][loc]) ? STRINGS[key][loc] : key;
  }

  function applyTranslations() {
    var nodes = document.querySelectorAll('[data-t]');
    for (var i = 0; i < nodes.length; i++) {
      var key = nodes[i].getAttribute('data-t');
      if (key) nodes[i].textContent = t(key);
    }
  }

  function bindSelector(selectEl) {
    if (!selectEl) return;
    selectEl.innerHTML = Object.keys(LANGUAGES).map(function (code) {
      return '<option value="' + code + '">' + LANGUAGES[code] + '</option>';
    }).join('');
    selectEl.value = getLocale();
    selectEl.addEventListener('change', function () {
      setLocale(selectEl.value);
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.documentElement.lang = getLocale();
    applyTranslations();
    var sel = document.getElementById('langSelect');
    if (sel) bindSelector(sel);
  });

  return {
    LANGUAGES: LANGUAGES,
    getLocale: getLocale,
    setLocale: setLocale,
    t: t,
    bindSelector: bindSelector
  };
})();

