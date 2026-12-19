document.querySelectorAll('[data-dialog]').forEach(function (b) { b.addEventListener('click', function () { var d = document.getElementById(b.dataset.dialog); if (d) d.showModal(); }); });
document.querySelectorAll('dialog [data-close]').forEach(function (b) { b.addEventListener('click', function () { b.closest('dialog').close(); }); });
document.querySelectorAll('form[data-once]').forEach(function (f) { f.addEventListener('submit', function () { f.querySelectorAll('button[type=submit]').forEach(function (b) { b.disabled = true; }); }); });
