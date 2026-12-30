<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Buku Jualan</title>
<script>
var t;try{t=localStorage.getItem('tema')}catch(e){}
if(t?t==='dark':matchMedia('(prefers-color-scheme:dark)').matches)document.documentElement.classList.add('dark');
</script>
@viteReactRefresh
@vite(['resources/css/app.css', 'resources/js/app.jsx'])
</head>
<body>
@php($props = [
    'halaman' => $halaman, 'data' => $data, 'base' => url('/'), 'csrf' => csrf_token(),
    'ok' => session('ok'), 'errors' => $errors->all(), 'old' => (object) session()->getOldInput(),
])
<div id="app" data-props="{{ json_encode($props) }}"></div>
</body>
</html>