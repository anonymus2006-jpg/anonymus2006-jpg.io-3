-- @mssql Chat Query Editor (bernardino\MSSQLSERVER01:PolleriaDB:)
# python
import pyodbc

# Instalar: pip install pyodbc
driver = '{ODBC Driver 17 for SQL Server}'
server = r'bernardino\\MSSQLSERVER01'
database = 'PolleriaDB'

conn_str = (
    f'DRIVER={driver};'
    f'SERVER={server};'
    f'DATABASE={database};'
    'Trusted_Connection=yes;'
)

qry = """-- Created by GitHub Copilot in VSCode MSSQL - review carefully before executing
SELECT TOP 100 * FROM INFORMATION_SCHEMA.TABLES;
"""

try:
    conn = pyodbc.connect(conn_str, autocommit=False)
    cur = conn.cursor()
    cur.execute(qry)
    for row in cur.fetchall():
        print(row)
except Exception as e:
    print("Error:", e)
finally:
    try:
        conn.close()
    except:
        pass
