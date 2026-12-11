<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>San Francisco de Asís</title>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{BASE_DIR}}/public/css/appstyle.css" />
  <link rel="stylesheet" href="{{BASE_DIR}}/public/css/tables.css" />
  <script src="https://kit.fontawesome.com/{{FONT_AWESOME_KIT}}.js" crossorigin="anonymous"></script>
  {{foreach SiteLinks}}
  <link rel="stylesheet" href="{{~BASE_DIR}}/{{this}}" />
  {{endfor SiteLinks}}
  {{foreach BeginScripts}}
  <script src="{{~BASE_DIR}}/{{this}}"></script>
  {{endfor BeginScripts}}
  <link rel="stylesheet" href="{{BASE_DIR}}/public/css/pharmacy.css" />
  <link rel="icon" type="image/png" href="{{BASE_DIR}}/public/imgs/san-francisco-de-asis.png" />
</head>

<body class="pharmacy">
  <header class="site-header">
    <input type="checkbox" class="menu_toggle" id="menu_toggle" aria-label="Mostrar menú" aria-controls="menu" />
    <label for="menu_toggle" class="menu_toggle_icon">
      <div class="hmb dgn pt-1"></div>
      <div class="hmb hrz"></div>
      <div class="hmb dgn pt-2"></div>
    </label>
    <a class="site-brand" href="index.php?page={{PUBLIC_DEFAULT_CONTROLLER}}">
      <img src="{{BASE_DIR}}/public/imgs/san-francisco-de-asis.png" alt="" width="48" height="48" />
      <span><strong>Farmacia San Francisco de Asís</strong><small>Clínica San Francisco de Asís</small></span>
    </a>
    <nav id="menu" aria-label="Navegación principal">
      <ul>
        <li><a href="index.php?page={{PRIVATE_DEFAULT_CONTROLLER}}"><i class="fas fa-home"></i>&nbsp;Inicio</a></li>
        {{foreach NAVIGATION}}
            <li><a href="{{nav_url}}">{{nav_label}}</a></li>
        {{endfor NAVIGATION}}
        <li><a href="index.php?page=Sec_Logout"><i class="fas fa-sign-out-alt"></i>&nbsp;Salir</a></li>
      </ul>
    </nav>
    {{with login}}
    <span class="username">{{userName}} <a href="index.php?page=Sec_Logout"><i class="fas fa-sign-out-alt"></i></a></span>
    {{endwith login}}
  </header>
  <main id="contenido">
    {{if siteNotice}}<p class="site-notice" role="status">{{siteNotice}}</p>{{endif siteNotice}}
    {{{page_content}}}
  </main>
  <footer>
    <span><strong>Farmacia San Francisco de Asís</strong> · Reitoca, Francisco Morazán</span><span>&copy; {{~CURRENT_YEAR}} Clínica San Francisco de Asís</span>
  </footer>
  {{foreach EndScripts}}
  <script src="{{~BASE_DIR}}/{{this}}"></script>
  {{endfor EndScripts}}
</body>
</html>
