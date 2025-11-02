// Filtrado de productos con animaciones
document.addEventListener('DOMContentLoaded', function() {
    const filtros = document.querySelectorAll('.filtro-btn');
    const productos = document.querySelectorAll('.producto');

    filtros.forEach(filtro => {
        filtro.addEventListener('click', function() {
            // Remover clase active de todos los botones
            filtros.forEach(btn => btn.classList.remove('active'));
            // Agregar clase active al botón clickeado
            this.classList.add('active');

            const estadoFiltro = this.getAttribute('data-estado');

            // Filtrar productos con animación
            productos.forEach((producto, index) => {
                const estadoProducto = producto.getAttribute('data-estado');
                
                if (estadoFiltro === 'todos' || estadoProducto === estadoFiltro) {
                    producto.classList.remove('oculto');
                    // Animación de entrada
                    producto.style.opacity = '0';
                    producto.style.transform = 'scale(0.9)';
                    setTimeout(() => {
                        producto.style.transition = 'all 0.3s ease';
                        producto.style.opacity = '1';
                        producto.style.transform = 'scale(1)';
                    }, index * 50);
                } else {
                    producto.classList.add('oculto');
                }
            });
        });
    });
});

