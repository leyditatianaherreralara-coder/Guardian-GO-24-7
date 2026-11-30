<?php
/**
 * 1. Módulo de Página Principal (Landing Page) - Guardian Go 24/7.
 * 2. Ubicación: views/index.php
 * 3. Autores: Tatiana Herrera & Thomas Cortés (Ficha 3186631).
 */

// 4. Comprueba si la sesión no ha sido iniciada previamente
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 6. Recupera el nombre de usuario desde las claves unificadas de la sesión actual, si existe
$nombre_usuario = $_SESSION['usuario']['nombre'] ?? $_SESSION['nombre_usuario'] ?? null;

// 7. Recupera y normaliza (minúsculas sin tildes) el rol del usuario logueado ('anfitrion' o 'cuidador')
$rol_raw     = $_SESSION['usuario']['rol'] ?? $_SESSION['rol_usuario'] ?? $_SESSION['rol'] ?? null;
$rol_usuario = $rol_raw ? str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], mb_strtolower(trim($rol_raw), 'UTF-8')) : null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <!-- Esta línea le dice al navegador del celular "no hagas zoom raro, usa el ancho real de la pantalla".
         Sin esto, el celular a veces simula ser un monitor de escritorio y por eso todo se ve chiquito y apretado. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio - Guardian Go 24/7</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/estilos.css">

    <style>
        /* * significa "aplícale esto a TODOS los elementos de la página" */
        * {
            box-sizing: border-box; /* Con esto, el padding y el borde de un elemento se cuentan DENTRO
                                        de su ancho, en vez de sumarse aparte. Sin esta línea, cosas como
                                        el header con padding: 18px 50px terminarían siendo más anchas
                                        de lo que uno espera, y eso es una de las causas típicas de que
                                        el contenido se salga de la pantalla en el celular. */
        }

        /* 🔧 ARREGLO: agregamos reglas también al <html>, no solo al <body>.
           Antes solo el body tenía overflow-x: hidden, pero en varios navegadores de celular
           (sobre todo Safari de iPhone) si el html no tiene el mismo tope, el navegador igual
           deja que la página se corra hacia los lados y aparece ese "recorte" raro que se ve
           en tus capturas, donde el botón "Registrarse" queda cortado en el borde. */
        html {
            overflow-x: hidden; /* No permitas scroll horizontal a nivel de toda la página */
            width: 100%;        /* El html nunca debe medir más que el ancho real de la pantalla */
        }

        body {
            margin: 0;
            padding: 0;
            background-color: #FAF8F5;
            font-family: 'Plus Jakarta Sans', sans-serif;
            display: flex;
            flex-direction: column; /* Apila el header, el main y el footer uno debajo del otro */
            min-height: 100vh;      /* Que la página ocupe mínimo toda la altura de la pantalla */
            overflow-x: hidden;     /* Igual que en html: nunca dejes que aparezca scroll lateral */
            width: 100%;            /* 🔧 ARREGLO: forzamos a que el body nunca sea más ancho que la pantalla */
        }

        @keyframes flotarMascota {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-12px); }
            100% { transform: translateY(0px); }
        }

        .contenedor-flotante {
            animation: flotarMascota 4s ease-in-out infinite; /* Hace que la foto circular "flote" suavemente */
        }

        .btn-puerta-pet {
            position: relative;
            display: inline-flex;             /* Acomoda el texto y el ícono en fila, uno al lado del otro */
            align-items: center;               /* Centra verticalmente el contenido del botón */
            justify-content: space-between;    /* Separa el texto del ícono, cada uno a un extremo */
            background-color: #2D6A4F;
            color: #FFF;
            padding: 10px 20px;
            border-radius: 30px;               /* Bordes bien redondeados, forma de "píldora" */
            text-decoration: none;
            font-weight: 700;
            font-size: 0.9rem;
            overflow: hidden;                  /* Oculta la mascota cuando se desliza fuera del botón */
            transition: background 0.3s ease, transform 0.35s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.35s cubic-bezier(0.22, 1, 0.36, 1);
            min-width: 155px;
            cursor: pointer;
            box-shadow: 0 6px 20px rgba(45, 106, 79, 0.35);
            white-space: nowrap;               /* El texto "Registrarse" no se parte en dos líneas */
            flex-shrink: 0;                     /* 🔧 ARREGLO: evita que el navegador "aplaste" el botón
                                                    intentando encogerlo más de la cuenta cuando hay poco
                                                    espacio; preferimos que se vaya a otra línea completo
                                                    a que se deforme. */
        }

        .btn-puerta-pet:hover {
            background-color: #00A86B;
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 168, 107, 0.45);
        }

        .animacion-container {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-left: 8px;
        }

        .puerta-icon {
            width: 20px;
            height: 22px;
            fill: #EAEFEA;
            transition: transform 0.3s ease;
        }

        .mascota-pet {
            width: 18px;
            height: 18px;
            fill: #D4A373;
            transform: translateX(0);
            transition: transform 0.5s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.3s ease;
        }

        .btn-puerta-pet:hover .mascota-pet {
            transform: translateX(16px) scale(0.85);
            opacity: 0;
        }

        /* --- Estructura principal y responsiva optimizada --- */
        header {
            background: #FFFDF9;
            padding: 18px 50px;
            display: flex;
            align-items: center;
            justify-content: space-between; /* Logo a la izquierda, botones a la derecha */
            border-bottom: 1px solid #EAEAEA;
            position: relative;
            z-index: 10;
            flex-wrap: wrap;   /* 🔧 ARREGLO: si el logo + el menú + los botones no caben en una sola
                                  fila (por ejemplo en tablets a medio camino entre celular y escritorio),
                                  que el sobrante pase a una segunda línea en vez de salirse de la pantalla
                                  o quedar tapado. Es una red de seguridad extra, además de que a los 900px
                                  igual lo apilamos en columna más abajo. */
            row-gap: 12px;     /* Si llega a partirse en dos líneas por el wrap de arriba, deja un
                                  respiro vertical entre ellas para que no se peguen. */
        }

        .main-content {
            flex: 1;
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 40px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 40px;
            position: relative;
            width: 100%;
        }

        .main-texto {
            flex: 1;
            max-width: 580px;
            position: relative;
            z-index: 2;
            min-width: 0; /* 🔧 ARREGLO: por defecto, un elemento dentro de un contenedor flex se niega
                              a encogerse más allá del tamaño de su propio contenido (por ejemplo, del
                              título grande). Eso hace que en pantallas angostas el texto empuje el
                              layout y se genere scroll horizontal. Con min-width: 0 le damos permiso
                              al navegador de encogerlo normalmente y dejar que el texto se ajuste. */
        }

        .main-imagen-container {
            flex: 1;
            display: flex;
            justify-content: center;
            position: relative;
            z-index: 2;
            min-width: 0; /* 🔧 ARREGLO: mismo motivo que arriba, aplicado a la columna de la foto */
        }

        .contenedor-flotante {
            width: 420px;
            height: 420px;
            border-radius: 50%;   /* Círculo perfecto */
            overflow: hidden;     /* Recorta la foto para que quede dentro del círculo */
            box-shadow: 0 20px 40px rgba(0,0,0,0.08);
            border: 8px solid #FFFDF9;
            background: #EFECE6;
            max-width: 100%;      /* 🔧 ARREGLO: aunque abajo lo achicamos a 280px en móvil, dejamos
                                      este seguro extra para que nunca sea más ancho que su contenedor,
                                      cubriendo también tamaños intermedios que no caen justo en el
                                      breakpoint de 900px. */
        }

        .contenedor-flotante img {
            width: 100%;
            height: 100%;
            object-fit: cover; /* La imagen llena el círculo sin deformarse, recortando lo que sobre */
        }

        footer {
            background: #1B3A2B;
            color: #FFF;
            text-align: center;
            padding: 18px;
            width: 100%;
        }

        /* --- Breakpoint para móviles y tablets --- */
        @media (max-width: 900px) {
            header {
                flex-direction: column !important; /* Logo, menú y botones, uno debajo del otro */
                padding: 15px 20px !important;
                gap: 15px !important;
                text-align: center;
            }

            /* 🔧 ARREGLO: le pusimos una clase (header-logo) al div del logo en el HTML de más abajo,
               para poder apuntarle directo con CSS. Antes este bloque no tenía ninguna regla propia
               en el celular, así que si el logo + el texto "GUARDIAN GO 24/7" no cabían en una línea,
               se salían del contenedor por la derecha (justo lo que se ve cortado en tus capturas). */
            .header-logo {
                width: 100%;
                justify-content: center !important; /* Centra el ícono y el texto del logo */
                flex-wrap: wrap !important;          /* Si no cabe, que el texto pase abajo del ícono */
                gap: 8px !important;
            }

            /* 🔧 ARREGLO: el nav (Inicio / Sobre Nosotros) tampoco tenía forma de "envolver" su
               contenido. Le agregamos flex-wrap para que, si el espacio es muy angosto, los dos
               enlaces se acomoden en líneas distintas en lugar de empujar el ancho de la página. */
            .header-nav {
                width: 100%;
                gap: 20px !important;
                flex-wrap: wrap !important;
                justify-content: center !important;
            }

            /* 🔧 ARREGLO: este es el cambio más importante. El div con "Iniciar Sesión" y el botón
               "Registrarse" no tenía NINGUNA regla en el celular (antes el CSS solo tocaba <header nav>,
               nunca este div). Por eso ese botón era el que más se cortaba en tus dos capturas.
               Le pusimos la clase header-acciones para poder centrarlo y dejar que envuelva su
               contenido en dos líneas si hace falta, en vez de irse fuera de la pantalla. */
            .header-acciones {
                width: 100%;
                justify-content: center !important;
                flex-wrap: wrap !important;
                gap: 12px !important;
            }

            .main-content {
                flex-direction: column !important;
                padding: 20px 20px !important;
                text-align: center;
                gap: 35px !important;
                margin: 20px auto !important;
            }

            /* 🔧 ARREGLO: forzamos que estas dos columnas usen el 100% del ancho disponible en vez de
               "encogerse al contenido" (que es lo que pasa por defecto cuando un flex en columna tiene
               align-items: center). Sin esto, textos largos podían quedar más anchos que la pantalla. */
            .main-content, .main-texto, .main-imagen-container {
                width: 100% !important;
            }

            .main-texto {
                max-width: 100% !important;
                display: flex;
                flex-direction: column;
                align-items: center;
            }

            .main-texto h1 {
                font-size: 2.3rem !important;
                line-height: 1.2 !important;
            }

            .main-texto p {
                font-size: 1rem !important;
            }

            .main-texto > div:last-child {
                justify-content: center !important;
                flex-wrap: wrap;
            }

            .contenedor-flotante {
                width: 280px !important;
                height: 280px !important;
            }

            /* 🔧 ARREGLO: la insignia "Cuidadores verificados" (el div blanco con el 🎓) está
               centrada con position: absolute + translateX(-50%). Si el texto es más ancho que la
               pantalla, ese truco de centrado hace que la mitad de la insignia se salga por cada
               lado. Con max-width y permitiendo que el texto se acomode en dos líneas si hace
               falta, evitamos que eso pase en pantallas muy angostas. */
            .main-imagen-container > div:last-child {
                max-width: 90% !important;
                white-space: normal !important;
                text-align: center;
            }
        }

        /* 🔧 ARREGLO NUEVO: agregamos este segundo breakpoint para celulares realmente angostos
           (como el iPhone SE, 375px, o más pequeños). El de arriba (900px) ya acomoda todo en
           columna, pero a este tamaño el texto del logo y el botón de "Registrarse" siguen
           quedando un poco justos, así que aquí los achicamos un poco más solo en esos casos. */
        @media (max-width: 420px) {
            .header-logo span {
                font-size: 1.05rem !important; /* Texto del logo un poco más chico */
            }

            .btn-puerta-pet {
                padding: 8px 14px !important;
                min-width: 0 !important;       /* Deja que el botón se ajuste a su contenido real */
                font-size: 0.85rem !important;
            }

            .header-acciones a[href="login.php"] {
                font-size: 0.85rem !important;
                padding: 8px 6px !important;
            }
        }
    </style>
</head>
<body>

    <header>
        <!-- 🔧 ARREGLO: se le agregó class="header-logo" para poder controlarlo desde el CSS de arriba -->
        <div class="header-logo" style="display: flex; align-items: center; gap: 10px;">
            <img src="../img/logo.jpg" alt="Guardian Go 24/7" style="height: 38px; object-fit: contain;">
            <span style="font-weight: 700; font-size: 1.25rem; color: #2D6A4F;">
                GUARDIAN GO <span style="color: #D4A373;">24/7</span>
            </span>
        </div>

        <!-- 🔧 ARREGLO: se le agregó class="header-nav" -->
        <nav class="header-nav" style="display: flex; gap: 30px; align-items: center;">
            <a href="index.php" style="text-decoration: none; color: #2D6A4F; font-weight: 600; font-size: 0.95rem;">Inicio</a>
            <a href="sobre_nosotros.php" style="text-decoration: none; color: #555; font-weight: 500; font-size: 0.95rem;">Sobre Nosotros</a>
        </nav>

        <!-- 🔧 ARREGLO: se le agregó class="header-acciones", este div era el que no tenía
             ninguna regla responsive antes y por eso el botón "Registrarse" se cortaba en el celular -->
        <div class="header-acciones" style="display: flex; align-items: center; gap: 15px;">
            <?php if ($nombre_usuario): ?>
                <!-- Saludo y acceso directo al panel correspondiente según el rol en sesión -->
                <span style="font-size: 0.9rem; font-weight: 600; color: #344E41; background: #F4F1EA; padding: 8px 14px; border-radius: 20px;">
                    🐾 Hola, <?= htmlspecialchars($nombre_usuario) ?> (<?= $rol_usuario === 'cuidador' ? 'Cuidador' : 'Anfitrión' ?>)
                </span>
                <a href="<?= $rol_usuario === 'cuidador' ? 'panel_cuidador.php' : 'panel_anfitrion.php' ?>" style="text-decoration: none; background: #2D6A4F; color: #FFF; padding: 7px 16px; border-radius: 20px; font-weight: 600; font-size: 0.88rem;">Mi Panel</a>
                <a href="salir.php" style="text-decoration: none; background: #FFF; color: #C0392B; border: 1px solid #F5B7B1; padding: 7px 16px; border-radius: 20px; font-weight: 600; font-size: 0.88rem;">Salir</a>
            <?php else: ?>
                <a href="login.php" style="text-decoration: none; color: #2D6A4F; font-weight: 600; font-size: 0.9rem; padding: 8px 16px;">Iniciar Sesión</a>

                <a href="registro.php" class="btn-puerta-pet">
                    <span>Registrarse</span>
                    <div class="animacion-container">
                        <svg class="mascota-pet" viewBox="0 0 24 24">
                            <path d="M12,2A3,3 0 0,1 15,5V7H17A2,2 0 0,1 19,9V15A2,2 0 0,1 17,17H16V20A1,1 0 0,1 15,21H13A1,1 0 0,1 12,20V17H11V20A1,1 0 0,1 10,21H8A1,1 0 0,1 7,20V17H6A2,2 0 0,1 4,15V9A2,2 0 0,1 6,7H8V5A3,3 0 0,1 11,2H12Z"/>
                        </svg>
                        <svg class="puerta-icon" viewBox="0 0 24 24">
                            <path d="M19,3H5C3.89,3 3,3.89 3,5V19A2,2 0 0,0 5,21H19A2,2 0 0,0 21,19V5C21,3.89 20.1,3 19,3M11,5H19V19H11V5M16,11V13H18V11H16Z"/>
                        </svg>
                    </div>
                </a>
            <?php endif; ?>
        </div>
    </header>

    <main class="main-content">
        <svg style="position: absolute; top: 10%; left: -5%; width: 110%; height: 80%; pointer-events: none; z-index: 0;" viewBox="0 0 1000 400" fill="none">
            <path d="M50 350 Q 300 250, 500 280 T 950 150" stroke="#C2D6C6" stroke-width="2" stroke-dasharray="6 6"/>
        </svg>

        <div class="main-texto">
            <div style="display: inline-flex; align-items: center; gap: 6px; background: #EAEFEA; color: #2D6A4F; padding: 6px 14px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; margin-bottom: 20px;">
                <span>🌱</span> Cuidado con Amor & Tranquilidad
            </div>

            <h1 style="font-size: 3.2rem; font-weight: 800; color: #1B3A2B; line-height: 1.15; margin: 0 0 20px 0;">
                Tu hogar y tus mascotas en las <span style="font-style: italic; font-weight: 400; color: #2D6A4F;">mejores manos</span>
            </h1>

            <p style="font-size: 1.05rem; color: #555555; line-height: 1.6; margin-bottom: 35px;">
                Conectamos anfitriones con cuidadores verificados en una plataforma segura y confiable.
            </p>

            <div style="display: flex; gap: 15px; align-items: center;">
                <a href="registro.php" class="btn-puerta-pet" style="padding: 12px 24px; font-size: 0.95rem;">
                    <span>Registrarse</span>
                    <div class="animacion-container">
                        <svg class="mascota-pet" viewBox="0 0 24 24">
                            <path d="M12,2A3,3 0 0,1 15,5V7H17A2,2 0 0,1 19,9V15A2,2 0 0,1 17,17H16V20A1,1 0 0,1 15,21H13A1,1 0 0,1 12,20V17H11V20A1,1 0 0,1 10,21H8A1,1 0 0,1 7,20V17H6A2,2 0 0,1 4,15V9A2,2 0 0,1 6,7H8V5A3,3 0 0,1 11,2H12Z"/>
                        </svg>
                        <svg class="puerta-icon" viewBox="0 0 24 24">
                            <path d="M19,3H5C3.89,3 3,3.89 3,5V19A2,2 0 0,0 5,21H19A2,2 0 0,0 21,19V5C21,3.89 20.1,3 19,3M11,5H19V19H11V5M16,11V13H18V11H16Z"/>
                        </svg>
                    </div>
                </a>

                <a href="login.php" style="text-decoration: none; color: #2D6A4F; font-weight: 700; font-size: 0.95rem; padding: 14px 10px; border-bottom: 2px solid #2D6A4F;">
                    Iniciar sesión
                </a>
            </div>
        </div>

        <div class="main-imagen-container">
            <div class="contenedor-flotante">
                <img src="../img/perro_feliz.jpg" alt="Perrito feliz">
            </div>

            <div style="position: absolute; bottom: 20px; left: 50%; transform: translateX(-50%); background: #FFFFFF; padding: 10px 18px; border-radius: 30px; box-shadow: 0 8px 25px rgba(0,0,0,0.1); display: flex; align-items: center; gap: 8px; border: 1px solid #EFECE6; white-space: nowrap;">
                <span style="font-size: 1.1rem;">🎓</span>
                <span style="font-weight: 700; font-size: 0.85rem; color: #2D6A4F;">Cuidadores verificados</span>
            </div>
        </div>
    </main>

    <footer>
        <p style="margin: 0; font-size: 0.85rem; color: #D8F3DC;">
            © 2026 Guardian Go 24/7. Thomas Cortes y Tatiana Herrera Ficha 3186631
        </p>
    </footer>

</body>
</html>