# Evidencias – Caída y restauración de la base de datos

Responsable: Hugo Benavides (Infraestructura y continuidad – BD).
Prueba realizada el 05-12-2026 en el laboratorio local con datos ficticios. Las horas están en hora de Ecuador.

## Capturas (`capturas/`)

| Archivo | Fase | Qué muestra |
| --- | --- | --- |
| `antes_01_app_y_datos_iniciales.png` | 1 | Versión `v1.0-vulnerable`, app en HTTP 200 y dos clientes con pedido creados por la API |
| `antes_02_sin_mecanismo_de_respaldo.png` | 1 | No existe carpeta `scripts/`, ni respaldos, ni tarea programada |
| `antes_03_caida_bd_app_http500.png` | 1 | `DROP DATABASE`: catálogo y login responden HTTP 500 (`Unknown database`) |
| `antes_04_recuperacion_sin_respaldo.png` | 1 | Solo se puede reimportar el volcado del 22-07-2025 |
| `antes_05_datos_perdidos.png` | 1 | Los clientes y pedidos nuevos desaparecieron; el login de `cliente_demo1` falla |
| `despues_01_respaldo_manual.png` | 2 | Misma operación y primer respaldo con SHA-256 y manifest |
| `despues_02_respaldo_automatico_cron.png` | 2 | Tarea `cron` y respaldo generado sin intervención |
| `despues_03_caida_bd_simulada.png` | 3 | `simular_caida_bd.sh`: misma pérdida, app en HTTP 500, respaldos disponibles |
| `despues_04_restauracion_rto.png` | 3 | `restore_db.sh --ultimo`: SHA-256, 5/5 tablas verificadas, HTTP 200 y RTO |
| `despues_05_datos_recuperados.png` | 3 | Los clientes del respaldo vuelven y pueden iniciar sesión |
| `despues_06_restauracion_de_prueba.png` | 3 | Restauración en `natuclean_prueba` sin tocar la base en uso |
| `despues_07_respaldo_alterado_rechazado.png` | 3 | Un respaldo modificado se rechaza; sin base no se genera respaldo vacío |

## Registros (`logs/`)

- `fase1_*.txt`, `fase3_*.txt`: salida completa de la terminal de cada prueba.
- `backup.log`, `restore.log`, `simulacion_caida.log`: registros generados por los scripts.

## Cómo repetir la prueba

Ver `docs/04_plan_contingencia.md`, secciones 6 y 7.
