from flask import Flask, render_template, request, jsonify, send_file
import sqlite3
import pandas as pd  # Importación correcta de pandas

app = Flask(__name__)

# Función para conectar a la base de datos
def conectar_db():
    conn = sqlite3.connect("database.db")
    conn.row_factory = sqlite3.Row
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
    return jsonify([dict(row) for row in datos])

# Ruta para agregar un producto al inventario
@app.route("/api/inventario", methods=["POST"])
def agregar_producto():
    data = request.json
    conn = conectar_db()
    cursor = conn.cursor()
    cursor.execute("INSERT INTO inventario (nombre, precio, cantidad) VALUES (?, ?, ?)",
                   (data["nombre"], data["precio"], data["cantidad"]))
    conn.commit()
    conn.close()
    return jsonify({"mensaje": "Producto agregado con éxito"})

# Ruta para registrar una venta
@app.route("/api/ventas", methods=["POST"])
def registrar_venta():
    data = request.json
    conn = conectar_db()
    cursor = conn.cursor()

    # Verificar stock
    cursor.execute("SELECT cantidad, precio FROM inventario WHERE id = ?", (data["producto_id"],))
    producto = cursor.fetchone()
    if not producto or producto["cantidad"] < data["cantidad"]:
        return jsonify({"error": "Stock insuficiente"}), 400

    # Registrar la venta
    total = producto["precio"] * data["cantidad"]
    cursor.execute("INSERT INTO ventas (fecha, producto_id, cantidad, total) VALUES (datetime('now'), ?, ?, ?)",
                   (data["producto_id"], data["cantidad"], total))

    # Actualizar el inventario
    cursor.execute("UPDATE inventario SET cantidad = cantidad - ? WHERE id = ?",
                   (data["cantidad"], data["producto_id"]))
    conn.commit()
    conn.close()
    return jsonify({"mensaje": "Venta registrada con éxito"})

# Ruta para exportar datos a Excel
@app.route("/exportar", methods=["GET"])
def exportar_datos():
    conn = conectar_db()
    inventario = pd.read_sql_query("SELECT * FROM inventario", conn)
    ventas = pd.read_sql_query("SELECT * FROM ventas", conn)
    conn.close()

    with pd.ExcelWriter("reporte.xlsx") as writer:
        inventario.to_excel(writer, sheet_name="Inventario", index=False)
        ventas.to_excel(writer, sheet_name="Ventas", index=False)

    return send_file("reporte.xlsx", as_attachment=True)

if __name__ == "__main__":
    app.run(debug=True)