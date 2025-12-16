# Setup rápido para Polleria (PHP + SQL Server)

Este README resume los pasos para dejar funcionando el backend PHP con SQL Server y probar el sistema.

1) Crear la base de datos y tablas (SQL Server)
- Abrir SQL Server Management Studio (SSMS) con un usuario que tenga permisos.
- Ejecutar el script `sql/schema.sql` provisto en este repositorio.

2) Configurar PHP (Windows)
- Instalar la extensión del driver SQL Server para PHP (sqlsrv / pdo_sqlsrv):
  - Descargar Microsoft Drivers for PHP for SQL Server apropiados para tu versión de PHP desde:
    https://learn.microsoft.com/es-es/sql/connect/php/download-drivers-php-sql-server
  - Copiar las DLL (`php_pdo_sqlsrv_xxx.dll`, `php_sqlsrv_xxx.dll`) a la carpeta `ext` de PHP y habilitarlas en `php.ini`:
    ```ini
    extension=php_sqlsrv.dll
    extension=php_pdo_sqlsrv.dll
    ```
  - Reiniciar el servidor web (IIS/Apache).

3) Verificar conexión desde PHP
- Abre en el navegador: `http://localhost/<ruta>/test_db.php` (ajusta la ruta según tu servidor).
- Debe mostrar "Conexión exitosa" y listar filas de `inventario`. Si hay error, revisa el mensaje.

4) Configuración de `api.php`
- `api.php` usa por defecto autenticación integrada de Windows (Integrated Security=SSPI). Para que funcione:
  - Ejecuta el pool/servicio web bajo una cuenta Windows que tenga permisos en la base de datos (ej. cuenta de servicio o IIS AppPool con privilegios).
  - Si prefieres usar SQL Authentication, reemplaza la conexión por:
    ```php
    $db = new PDO("sqlsrv:Server=$serverName;Database=$database", $user, $pass);
    ```
    y añade las variables `$user` y `$pass` en la parte superior de `api.php`.

  6) Uso de `config_db.json` y script de despliegue
  - Hemos añadido un archivo `config_db.json` en la raíz del proyecto donde puedes poner los parámetros de conexión:

  ```json
  {
    "server": "TU_SERVIDOR\\INSTANCIA",
    "database": "PolleriaDB",
    "integratedSecurity": true,
    "username": "",
    "password": ""
  }
  ```

  - Si `integratedSecurity` es `false`, `api.php` usará `username` y `password` (SQL Auth).
  - Para aplicar el script SQL automáticamente puedes usar `scripts/run_schema.ps1` (requiere `sqlcmd`):

  Ejemplo para ejecutar PowerShell en el directorio del repositorio:

  ```powershell
  .\scripts\run_schema.ps1
  ```

  El script lee `config_db.json` por defecto y ejecuta `sql/schema.sql` contra el servidor configurado.

5) Ejecutar la app
- Asegúrate de servir los archivos con IIS/Apache (no abrir `file://`).
- Abrir `ventas.html`, `inventario.html`, `ver facturas.html` desde el servidor.

6) Notas de depuración
- Si `api.php` devuelve errores 500, consulta los logs del servidor web y prueba `test_db.php`.
- Para entornos locales rápidos sin SQL Server se usarán los fallbacks a `localStorage` que están implementados en los archivos frontend.

Si quieres, puedo:
- Generar un script PowerShell para ejecutar el `schema.sql` automáticamente (requiere credenciales de SQL Server).
- Cambiar `api.php` para soportar un archivo de configuración con credenciales en vez de editar el código.

