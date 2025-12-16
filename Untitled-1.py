@app.route("/api/inventario", methods=["POST"])
def agregar_producto():
    print("Solicitud recibida en /api/inventario")  # Registro para depuración
    data = request.json
    print("Datos recibidos:", data)  # Registro para depuración
    ...