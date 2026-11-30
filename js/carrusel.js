// ==========================================================
// CONTROLADOR DEL CARRUSEL DE IMÁGENES AUTOMÁTICO
// ==========================================================

// Espera a que la estructura HTML del sitio cargue por completo
document.addEventListener('DOMContentLoaded', () => {

    // 1. Obtiene todas las diapositivas con la clase 'carousel-slide'
    const slides = document.querySelectorAll('.carousel-slide');

    // Guarda de seguridad: si esta página no tiene carrusel (por ejemplo
    // servicios.php o mensajes.php), 'slides' estará vacío y no hay nada
    // que animar — se detiene aquí para no generar errores en consola.
    if (slides.length === 0) return;

    // Variable para llevar el control del índice de la foto actual (Inicia en 0)
    let currentIndex = 0;

    // 2. Función encargada de hacer el cambio de imagen
    function nextSlide() {
        // Quita la clase 'active' de la imagen que se está mostrando actualmente
        slides[currentIndex].classList.remove('active');

        // Operación matemática con módulo (%): Incrementa 1 e indica cuál sigue.
        // Al llegar a la última foto (ej. foto 3 de 4), se reinicia automáticamente a 0.
        currentIndex = (currentIndex + 1) % slides.length;

        // Agrega la clase 'active' a la nueva imagen para mostrarla con opacidad 1
        slides[currentIndex].classList.add('active');
    }

    // 3. Temporizador de ejecución automática:
    // Ejecuta la función 'nextSlide' cada 3500 milisegundos (3.5 segundos)
    setInterval(nextSlide, 3500);
});