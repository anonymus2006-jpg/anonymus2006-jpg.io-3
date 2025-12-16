import sqlite3

conn = sqlite3.connect("database.db")
cursor = conn.cursor()

# Verificar las tablas existentes
cursor.execute("SELECT name FROM sqlite_master WHERE type='table';")
tablas = cursor.fetchall()
print("Tablas en la base de datos:", tablas)

# Verificar el esquema de las tablas
for tabla in tablas:
    cursor.execute(f"PRAGMA table_info({tabla[0]});")
    print(f"Esquema de la tabla {tabla[0]}:", cursor.fetchall())

conn.close()