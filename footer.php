</main>
<footer>About | Contact | Terms &copy; 2026 Surplus Food Marketplace</footer>
<script>
// Countdown timers: any element with data-secs counts down to expiry
function pad(n){ return String(n).padStart(2,'0'); }
function tick(){
  document.querySelectorAll('[data-secs]').forEach(function(el){
    var s = parseInt(el.getAttribute('data-secs'), 10);
    if (s <= 0) { el.textContent = 'Expired'; return; }
    var h = Math.floor(s/3600), m = Math.floor((s%3600)/60), sec = s%60;
    el.textContent = pad(h) + ':' + pad(m) + ':' + pad(sec);
    el.setAttribute('data-secs', s - 1);
  });
}
tick(); setInterval(tick, 1000);
</script>
</body>
</html>
