<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') | MAARIFA</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#fff;color:#0b1b3f;font:17px/1.6 system-ui,'Segoe UI',sans-serif}
header{background:#0b1b3f;color:#fff;padding:1.75rem 1.25rem}
header p{margin:0;color:#1ec8c2;font-weight:700;letter-spacing:.06em}
header h1{margin:.25rem 0 0;font-size:1.75rem;line-height:1.2}
header>*,main{max-width:42rem;margin-inline:auto!important}
main{padding:1.5rem 1.25rem 3rem}
h2{font-size:1.25rem;margin:2rem 0 .5rem}
li{margin:.4rem 0}
ul{padding-left:1.25rem}
a{color:#0b1b3f;font-weight:600}
label{display:block;font-weight:600;margin:1rem 0 .25rem}
input{width:100%;min-height:3rem;padding:.5rem .75rem;border:1px solid #52617e;border-radius:10px;font:inherit;color:inherit}
button{min-height:3rem;margin-top:1.25rem;padding:.5rem 1.25rem;border:0;border-radius:10px;background:#0b1b3f;color:#fff;font:inherit;font-weight:700;cursor:pointer}
button:disabled{opacity:.5}
:focus-visible{outline:3px solid #1ec8c2;outline-offset:2px}
#message{margin-top:1rem;font-weight:600}
.date{color:#52617e}
</style>
</head>
<body>
<header><p>MAARIFA</p><h1>@yield('title')</h1></header>
<main>@yield('content')</main>
</body>
</html>
