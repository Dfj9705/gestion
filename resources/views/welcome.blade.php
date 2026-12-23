<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Gestión · Administración comercial</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f8f9f4;color:#103b38;font-family:Inter,"Segoe UI",Arial,sans-serif}
.shell{width:min(1190px,88%);margin:auto;min-height:100svh;display:flex;flex-direction:column}
header,footer,.brand,.cta,.links{display:flex;align-items:center}
header,footer{justify-content:space-between;padding:28px 0}header{border-bottom:1px solid #103b3822}
.brand{gap:11px;font-size:25px;letter-spacing:-1px;font-weight:750}.brand svg{width:42px;height:42px}
header span,footer{font-size:14px;color:#526c66}
main{flex:1;display:grid;align-items:center;grid-template-columns:1fr 1fr;gap:3%;padding:55px 0}
h1{font-size:clamp(52px,6vw,88px);line-height:1.02;letter-spacing:-.066em;margin:0;font-weight:750}
em{font-style:normal;color:#087c6a}
p{max-width:425px;font-size:clamp(17px,1.5vw,21px);line-height:1.55;color:#49645f;margin:24px 0 34px}
.cta{background:#076c5c;color:white;text-decoration:none;border-radius:13px;width:fit-content;gap:32px;padding:17px 24px;font-weight:650;box-shadow:0 7px 20px #0b70561c}
.cta:hover{background:#074e45}.cta:focus-visible{outline:4px solid #e5aa30;outline-offset:4px}
.art{width:100%;max-height:62vh;display:block}
footer{border-top:1px solid #103b3822}.links{gap:12px}.links i{width:4px;height:4px;border-radius:50%;background:#75988c}
@media(max-width:760px){.shell{width:88%}header,footer{padding:19px 0}header span{font-size:12px}main{display:flex;flex-direction:column;justify-content:center;text-align:center;padding:36px 0;gap:24px}h1{font-size:clamp(44px,10vw,65px)}p{margin:18px auto 24px}.cta{margin:auto}.art{max-height:34vh;max-width:390px}footer{justify-content:center;font-size:12px}footer>span{display:none}}
</style>
</head>
<body>
<div class="shell">
<header>
<div class="brand"><svg viewBox="0 0 44 44" fill="none" aria-hidden="true"><rect width="44" height="44" rx="13" fill="#076c5c"/><path d="M10 30V22h6v8zm9 0V16h6v14z" fill="white"/><rect x="28" y="10" width="6" height="20" rx="1" fill="#ffcb68"/></svg>Gestión</div>
<span>Administración comercial</span>
</header>
<main>
<section>
<h1>Tu negocio,<br><em>en un solo lugar.</em></h1>
<p>Consulta tus existencias, registra ventas y revisa las cuentas de tu negocio.</p>
<a class="cta" href="{{ auth()->check() ? '/admin' : '/admin/login' }}">{{ auth()->check() ? 'Ir al panel' : 'Iniciar sesión' }}
<svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h16m-7-7 7 7-7 7"/></svg></a>
</section>
<svg class="art" viewBox="0 0 580 510" fill="none" aria-hidden="true">
<defs>
<linearGradient id="sky" x2=".4" y2="1"><stop stop-color="#bfe8d7"/><stop offset="1" stop-color="#e6f2db"/></linearGradient>
<linearGradient id="glass" x2="1" y2="1"><stop stop-color="#15564f"/><stop offset="1" stop-color="#093a38"/></linearGradient>
<g id="stripe"><path d="M0 0h47l5 73H-5z" fill="#08806c"/><path d="M-5 73h57v9a28.5 24 0 0 1-57 0z" fill="#056554"/></g>
<g id="box"><rect width="66" height="53" rx="3" fill="#df9157"/><path d="M0 3h66v12H0z" fill="#f3b677"/><path d="M26 0h14v23l-7-4-7 4z" fill="#ffdda4"/><path d="M9 44h14" stroke="#984e34" stroke-width="3"/></g>
</defs>
<path d="M52 425V248a238 218 0 0 1 476 0v177z" fill="url(#sky)"/>
<circle cx="400" cy="126" r="70" fill="#ffcc63"/>
<path d="M84 139h120c-4-19-18-25-36-21-15-37-58-30-60 4-13-2-20 5-24 17zM429 175h104c-5-16-18-21-29-18-12-32-50-23-53 4-13-2-19 3-22 14z" fill="#fffef6"/>
<ellipse cx="287" cy="442" rx="262" ry="21" fill="#d5e4cc"/>
<path fill="#e4ac6a" d="M113 178h366v252H113z"/>
<rect x="115" y="190" width="352" height="240" fill="#ffe0a4"/>
<rect x="137" y="258" width="188" height="135" rx="6" fill="url(#glass)" stroke="#fff5d9" stroke-width="9"/>
<path d="m145 332 65-65h31l-96 96zm24 41 106-106h11L180 373z" fill="white" opacity=".09"/>
<path d="M141 361h179v7H141z" fill="#f6cf89"/>
<use href="#box" transform="translate(160 318) scale(.8)"/><use href="#box" transform="translate(218 329) scale(.6)"/>
<path d="M284 339q-20-5-22-27 24 3 22 27m0 1q-4-29 21-38 2 24-21 38" fill="#81c7a2"/>
<path d="M268 337h32l-5 24h-22z" fill="#ee9961"/>
<path d="M132 394h198v9H132z" fill="#c98449"/>
<rect x="351" y="260" width="93" height="170" rx="4" fill="url(#glass)" stroke="#fff5d9" stroke-width="9"/>
<path d="M398 267v157m-40-47h79" stroke="#32786b" stroke-width="5"/>
<path d="M410 338v22" stroke="#ffca64" stroke-width="5" stroke-linecap="round"/>
<path d="M111 205h359v60H111z" fill="#bd774a" opacity=".22"/>
<rect x="118" y="131" width="346" height="34" rx="9" fill="#124d45"/>
<path d="M125 151h333l34 73H93z" fill="#fff8df"/>
@for($i=0;$i<7;$i++)
<path d="M{{125+$i*47.5}} 151h47.5L{{150+$i*57}} 224H{{93+$i*57}}Z" fill="{{ $i%2 ? '#fff9e6' : '#0b8973' }}"/>
<path d="M{{93+$i*57}} 224h57v5a28.5 23 0 0 1-57 0z" fill="{{ $i%2 ? '#ffedc4' : '#056958' }}"/>
@endfor
<rect x="103" y="427" width="385" height="12" rx="4" fill="#96664b"/>
<path d="M335 428h125l12 16H323z" fill="#ca9561"/>
<use href="#box" transform="translate(195 394) scale(.95)"/><use href="#box" transform="translate(250 407) scale(.74)"/>
<path d="M89 384q-50-12-51-67 44 5 51 67m1-5q-26-49 2-94 24 34-2 94" fill="#127562"/>
<path d="M89 386q2-46 43-60-3 42-43 60" fill="#479a76"/>
<path d="M57 384h67l-10 60H67z" fill="#dc7649"/><rect x="52" y="379" width="77" height="13" rx="4" fill="#f49760"/>
<path d="M494 421v-96" stroke="#73452f" stroke-width="7"/>
<ellipse cx="494" cy="326" rx="35" ry="58" fill="#117967"/>
<path d="M495 384q-11-60 16-108c40 34 21 105-16 108" fill="#086352"/>
<path d="M466 403h56l-7 41h-42z" fill="#e68753"/>
</svg>
</main>
<footer><span>Gestión comercial</span><div class="links">Inventario<i></i>Ventas<i></i>Contabilidad</div></footer>
</div>
</body>
</html>
