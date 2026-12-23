# Gestión en Laragon

Con Apache y MySQL activos abre https://gestion.test/admin/login en Chrome o Edge. El virtual host gestion.test.conf sirve únicamente public y permite acceso local. No hace falta ejecutar artisan serve. El usuario del panel es el mismo de la instalación anterior.

La base local gestion está en 127.0.0.1 puerto 3306. El usuario gestion_app tiene permisos solo sobre esa base. Respalda la base con MySQL y guarda .env en privado. No uses migrate:fresh en esta base. PHPUnit utiliza SQLite en memoria para aislar las pruebas.

Para registrar un cliente abre Clientes o usa + junto al cliente en el POS. Escribe el NIT y pulsa Consultar NIT. Revisa el nombre obtenido y completa la dirección antes de guardar. CF se registra manualmente. La consulta usa el servicio HTTPS de Tekra y las variables NIT_TEKRA_ de .env. La certificación sigue en modo XML local.

