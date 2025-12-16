const express = require('express');
const cors = require('cors');
const bodyParser = require('body-parser');
const sql = require('mssql');

const app = express();
app.use(cors());
app.use(bodyParser.json());

// Configura tu conexión a SQL Server
const config = {
    user: 'tu_usuario',
    password: 'tu_contraseña',
    server: 'loca', // o la IP/hostname de tu servidor SQL
    database: 'PolleriaDB',
    options: {
        encrypt: false, // true si usas Azure
        trustServerCertificate: true // para desarrollo local
    }
};

// Ruta para guardar una venta
app.post('/api/ventas', async(req, res) => {
    const { fecha, producto, cantidad, precioUnitario, total, metodoPago, cliente, observaciones } = req.body;
    try {
        let pool = await sql.connect(config);
        await pool.request()
            .input('fecha', sql.DateTime2, fecha)
            .input('cliente', sql.NVarChar(255), cliente)
            .input('producto', sql.NVarChar(255), producto)
            .input('cantidad', sql.Int, cantidad)
            .input('precio_unitario', sql.Decimal(10, 2), precioUnitario)
            .input('total', sql.Decimal(10, 2), total)
            // Si tienes columnas para metodoPago y observaciones, agrégalas aquí
            .query(`INSERT INTO ventas (fecha, cliente, producto, cantidad, precio_unitario, total)
                    VALUES (@fecha, @cliente, @producto, @cantidad, @precio_unitario, @total)`);
        res.json({ ok: true });
    } catch (err) {
        console.error(err);
        res.status(500).json({ error: 'Error al guardar la venta' });
    }
});

// Ruta para obtener todas las ventas
app.get('/api/ventas', async(req, res) => {
    try {
        let pool = await sql.connect(config);
        let result = await pool.request()
            .query('SELECT * FROM ventas ORDER BY fecha DESC');
        res.json(result.recordset);
    } catch (err) {
        console.error(err);
        res.status(500).json({ error: 'Error al obtener ventas' });
    }
});

app.listen(3000, () => {
    console.log('Backend escuchando en http://localhost:3000');
});