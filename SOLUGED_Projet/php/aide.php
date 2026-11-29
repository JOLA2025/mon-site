<?php
require_once __DIR__ . '/../config/auth.php';
$pageTitle = "Guide d'utilisation & Démonstration Vidéo";
require_once __DIR__ . '/header.php';
?>

<div class="card">
  <div class="card-header"><h3>Guide animé : utiliser SOLUGED pas à pas</h3></div>
  <iframe id="guideAnime" src="../html/guide-anime.html" title="Guide animé SOLUGED" style="width:100%;height:720px;border:0;border-radius:10px;"></iframe>
  <script>
    window.addEventListener('message', function (e) {
      if (e.origin === location.origin && e.data && e.data.sg) {
        document.getElementById('guideAnime').style.height = e.data.sg + 'px';
      }
    });
  </script>
</div>


<?php require_once __DIR__ . '/footer.php'; ?>