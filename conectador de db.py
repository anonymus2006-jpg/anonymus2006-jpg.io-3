from flask import Flask, render_template, request, jsonify
import sqlite3

app = Flask(__name__)

# Función para conectar a la base de datos
def conectar_db():
    conn = sqlite3.connect("database.db")  # Cambiado a database.db
    conn.row_factory = sqlite3.Row  # Permite acceder a los resultados como diccionarios
    return conn

# Ruta para la página de inventario
@app.route("/inventario")
def inventario():
    return render_template("inventario.html")

# Ruta para la página de ventas
@app.route("/ventas")
def ventas():
    return render_template("ventas.html")

# Ruta para obtener los datos del inventario
@app.route("/api/inventario", methods=["GET"])
def obtener_inventario():
    conn = conectar_db()
    cursor = conn.cursor()
    cursor.execute("SELECT * FROM inventario")
    datos = cursor.fetchall()
    conn.close()
    return jsonify([dict(row) for row in datos])  # Convertir filas a diccionarios

# Ruta para agregar un producto al inventario
@app.route("/api/inventario", methods=["POST"])
def agregar_producto():
    data = request.json
    nombre = data.get("nombre")
    precio = data.get("precio")
    cantidad = data.get("cantidad")

    conn = conectar_db()
    cursor = conn.cursor()
    cursor.execute("INSERT INTO inventario (nombre, precio, cantidad) VALUES (?, ?, ?)", (nombre, precio, cantidad))
    conn.commit()
    conn.close()
    return jsonify({"mensaje": "Producto agregado con éxito"})

# Ruta para registrar una venta
@app.route("/api/ventas", methods=["POST"])
def registrar_venta():
    data = request.json
    producto_id = data.get("producto_id")
    cantidad = data.get("cantidad")

    conn = conectar_db()
    cursor = conn.cursor()

    # Verificar stock
    cursor.execute("SELECT cantidad, precio FROM inventario WHERE id = ?", (producto_id,))
    resultado = cursor.fetchone()
    if not resultado or resultado["cantidad"] < cantidad:
        return jsonify({"error": "Stock insuficiente"}), 400

    # Registrar la venta
    precio = resultado["precio"]
    total = precio * cantidad
    cursor.execute("INSERT INTO ventas (fecha, producto_id, cantidad, total) VALUES (datetime('now'), ?, ?, ?)", (producto_id, cantidad, total))

    # Actualizar el inventario
    cursor.execute("UPDATE inventario SET cantidad = cantidad - ? WHERE id = ?", (cantidad, producto_id))
    conn.commit()
    conn.close()
    return jsonify({"mensaje": "Venta registrada con éxito"})

if __name__ == "__main__":
    app.run(debug=True)