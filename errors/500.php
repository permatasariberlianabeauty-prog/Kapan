<?php
http_response_code(500);
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>500 - Error</title>
<style>
body { background:#0A0E1A; color:#EAF1FF; font-family: system-ui, sans-serif; margin:0; min-height:100vh; display:grid; place-items:center; padding:20px; }
.box { text-align:center; max-width:420px; }
.code { font-size:4rem; font-weight:800; background:linear-gradient(135deg,#00D4FF,#7B2FFF); -webkit-background-clip:text; background-clip:text; -webkit-text-fill-color:transparent; }
a { color:#00D4FF; }
</style>
</head>
<body>
<div class="box">
  <div class="code">500</div>
  <h2>Server Error</h2>
  <p style="color:#97A3C2;">Terjadi kesalahan di server. Silakan coba lagi beberapa saat.</p>
  <a href="/">← Kembali</a>
</div>
</body>
</html>
