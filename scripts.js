// Obtener el inventario desde el backend
async function cargarInventario() {
    try {
        const response = await fetch('http://127.0.0.1:5000/api/inventario');
        if (!response.ok) throw new Error('Error al cargar el inventario');
        const inventario = await response.json();

        const inventarioContainer = document.getElementById('inventarioContainer');
        inventarioContainer.innerHTML = ''; // Limpiar contenido previo

        inventario.forEach(item => {
            inventarioContainer.innerHTML += `
                <div>
                    <h3>${item.Nombre}</h3>
                    <p>Precio: AR$${item.Precio.toFixed(2)}</p>
                    <p>Cantidad: ${item.Cantidad}</p>
                </div>
            `;
        });
    } catch (error) {
        console.error('Error al cargar el inventario:', error);
        alert('No se pudo cargar el inventario. Intenta nuevamente.');
    }
}

// Llamar a la función al cargar la página
document.addEventListener('DOMContentLoaded', cargarInventario);