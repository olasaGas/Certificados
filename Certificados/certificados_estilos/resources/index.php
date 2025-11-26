<?php 
/**
 * Archivo: index.php
 * Propósito: página de inicio (landing) del sistema de certificados del CURS.
 * Redirige automáticamente a usuarios autenticados a su panel correspondiente.
 */

session_start();

// Si el usuario ya está logueado, redirigir a su home correspondiente
if (isset($_SESSION['id_usuario']) && isset($_SESSION['rol'])) {
    $rol = $_SESSION['rol'];
    if ($rol === 'admin') {
        header("Location: /curs_certificados/app/home_admin.php");
        exit;
    } else {
        header("Location: /curs_certificados/app/home_user.php");
        exit;
    }
}

// Normalizamos ruta base (absoluta desde raíz del proyecto)
$basePath = '/curs_certificados/app/';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Certificados - Centro Universitario Regional Saladillo</title>
  <link rel="icon" href="../public/img/logo.png" type="image/png">
  <link rel="stylesheet" href="../public/css/style2.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
  <style>
    /* Modal Styles */
    .modal {
      display: none;
      position: fixed;
      z-index: 1000;
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      overflow: auto;
      background-color: rgba(0,0,0,0.6);
      backdrop-filter: blur(4px);
    }
    .modal-content {
      background-color: #fff;
      margin: 5% auto;
      padding: 30px;
      border-radius: 12px;
      width: 90%;
      max-width: 450px;
      box-shadow: 0 8px 32px rgba(0,0,0,0.3);
      animation: slideDown 0.3s ease-out;
    }
    @keyframes slideDown {
      from {
        transform: translateY(-50px);
        opacity: 0;
      }
      to {
        transform: translateY(0);
        opacity: 1;
      }
    }
    .close {
      color: #aaa;
      float: right;
      font-size: 28px;
      font-weight: bold;
      cursor: pointer;
      line-height: 20px;
      transition: color 0.3s;
    }
    .close:hover,
    .close:focus {
      color: #000;
    }
  </style>
</head>
<body>
  <header>
    <div class="header-content">
      <h1>Centro Universitario Regional Saladillo</h1>
    </div>
  </header>

  <main>
    <!-- Hero Section -->
    <section class="hero">
      <div class="hero-content">
        <div class="hero-text">
          <h2 class="fade-in">Sistema de Certificados</h2>
          <p class="fade-in-delay">Solicite y gestione sus certificados académicos de forma rápida y segura</p>
          
          <div class="hero-buttons fade-in-delay-2">
            <button class="btn btn-primary" onclick="openModal('loginModal')">
              <i class="bi bi-person-circle"></i>
              Ingresar
            </button>
            <button class="btn btn-secondary" onclick="openModal('registerModal')">
              <i class="bi bi-person-plus"></i>
              Registrarme
            </button>
          </div>
        </div>
        <div class="hero-illustration fade-in-delay">
          <div class="illustration-card">
            <i class="bi bi-file-earmark-text-fill"></i>
          </div>
        </div>
      </div>
    </section>

    <!-- Tipos de Certificados -->
    <section class="certificates-section">
      <h3>Tipos de Certificados Disponibles</h3>
      <div class="certificates-grid">
        <div class="certificate-card">
          <div class="card-icon">
            <i class="bi bi-calendar-check"></i>
          </div>
          <h4>Certificado de asistencia</h4>
          <p>Acredite su participación y asistencia a las cursadas regulares del ciclo académico.</p>
        </div>

        <div class="certificate-card">
          <div class="card-icon">
            <i class="bi bi-clipboard-check"></i>
          </div>
          <h4>Exámenes parciales</h4>
          <p>Constancia de rendición de evaluaciones parciales de cada materia.</p>
        </div>

        <div class="certificate-card">
          <div class="card-icon">
            <i class="bi bi-trophy"></i>
          </div>
          <h4>Exámenes finales</h4>
          <p>Certificado de rendición de exámenes finales.</p>
        </div>

        <div class="certificate-card">
          <div class="card-icon">
            <i class="bi bi-file-earmark-person"></i>
          </div>
          <h4>Alumno regular</h4>
          <p>Asegure el estar estudiando la carrera.</p>
        </div>
      </div>
    </section>

    <!-- Cómo Funciona -->
    <section class="how-it-works">
      <h3>¿Cómo Funciona?</h3>
      <div class="steps-container">
        <div class="step">
          <div class="step-number">1</div>
          <div class="step-content">
            <h4>Inicie sesión</h4>
            <p>Acceda con tus credenciales de alumno</p>
          </div>
        </div>

        <div class="step-arrow">
          <i class="bi bi-arrow-right"></i>
        </div>

        <div class="step">
          <div class="step-number">2</div>
          <div class="step-content">
            <h4>Solicite su certificado</h4>
            <p>Seleccione el tipo que necesita</p>
          </div>
        </div>

        <div class="step-arrow">
          <i class="bi bi-arrow-right"></i>
        </div>

        <div class="step">
          <div class="step-number">3</div>
          <div class="step-content">
            <h4>Espere la Aprobación</h4>
            <p>Depto. de Alumnos revisará su solicitud</p>
          </div>
        </div>

        <div class="step-arrow">
          <i class="bi bi-arrow-right"></i>
        </div>

        <div class="step">
          <div class="step-number">4</div>
          <div class="step-content">
            <h4>Retire</h4>
            <p>Reciba su certificado impreso</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Call to Action -->
    <section class="cta-section">
      <div class="cta-content">
        <h3>¿Listo para solicitar tu certificado?</h3>
        <p>Accede al sistema ahora y gestiona tus documentos de manera sencilla</p>
        <button class="btn btn-cta" onclick="openModal('loginModal')">
          Comenzar Ahora
          <i class="bi bi-arrow-right-circle"></i>
        </button>
      </div>
    </section>
  </main>

  <!--FOOTER-->
  <footer id="footer" class="footer">
    <div class="container footer-top">
        <div class="row gy-4">
            <div class="col-lg-4 col-md-6 footer-about">
                <a href="https://curs.saladillo.gob.ar/" class="logo d-flex align-items-center">
                    <span class="sitename">C.U.R.S.</span>
                </a>
                <div class="footer-contact pt-3">
                    <p><strong>Dirección:</strong><span>
                        <a href="https://www.google.com/maps/@-35.6296537,-59.7650601,337m/data=!3m1!1e3?authuser=0&entry=ttu&g_ep=EgoyMDI1MTEwOS4wIKXMDSoASAFQAw%3D%3D" target="_blank" rel="noopener noreferrer">
                            Zamorano 2960, Saladillo, Buenos Aires
                        </a>
                    </span></p>
                    <p><strong>Teléfono:</strong> <span>
                        <a href="tel:+54 9 2344 431190" target="_blank" rel="noopener noreferrer">
                            (2344) 43-1190
                        </a>
                    </span></p>
                    <p><strong>WhatsApp:</strong> <span>
                        <a href="https://wa.me/5492345653563" target="_blank" rel="noopener noreferrer"> (2345) 65-3563</a>
                    </span></p>
                    <p><strong>Email:</strong> <span>
                        <a href="https://mail.google.com/mail/?view=cm&fs=1&to=curs@saladillo.gob.ar" target="_blank" rel="noopener noreferrer">
                            curs@saladillo.gob.ar
                        </a>
                    </span></p>
                </div>
                <div class="social-links d-flex mt-4">
                    <a href="https://www.facebook.com/curs.saladillo" target="_blank" rel="noopener noreferrer">
                        <i class="bi bi-facebook"></i>
                    </a>
                    <a href="https://www.instagram.com/curs.saladillo/" target="_blank" rel="noopener noreferrer">
                        <i class="bi bi-instagram"></i>
                    </a>
                </div>
            </div>

            <div class="col-lg-6 col-md-12 container2">
                <a href="https://www.saladillo.gob.ar/"><img src="../public/img/Saladillo_logo.png" height="90" width="230" class="align-items-center justify-content-center" alt="Logo Saladillo"></a>
                <a href="https://www.saladillo.gob.ar/"><img src="../public/img/MejorConVos_logo.png" height="70" width="230" class="align-items-center justify-content-center" alt="Logo Mejor Con Vos"></a>
            </div>
        </div>
    </div>

    <div class="container copyright text-center mt-1">
        <p>© <span>Copyright</span> <strong class="px-1 sitename">C.U.R.S.</strong> <span> 2025 All Rights Reserved - Diseño y desarrollo: alumnos de la E.E.S.T. N°1 (Valentino Olasagaste, Antonieta Yancarelli)</span></p>
    </div>
</footer>

  <!-- Modal de login -->
  <div id="loginModal" class="modal">
    <div class="modal-content">
      <span class="close" onclick="closeModal('loginModal')">&times;</span>
      <?php include "../app/login.php"; ?>
    </div>
  </div>

  <!-- Modal de registro -->
  <div id="registerModal" class="modal">
    <div class="modal-content">
      <span class="close" onclick="closeModal('registerModal')">&times;</span>
      <?php include "../app/register.php"; ?>
    </div>
  </div>

  <script>
    function openModal(id) {
      document.getElementById(id).style.display = 'block';
    }
    
    function closeModal(id) {
      document.getElementById(id).style.display = 'none';
    }
    
    window.onclick = function(event) {
      if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
      }
    }
  </script>
</body>
</html>