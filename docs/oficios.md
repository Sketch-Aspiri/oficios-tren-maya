# Oficios y correspondencia (Tren Maya, Zona Oriente)

Sistema independiente del ecosistema (como Tickets y Dashboard). Plan completo en el plan de trabajo de 2026-12-03.

## Fase 1 (hecha)
- Oficios emitidos (folio automatico) y recibidos (numero externo), con adjunto, fecha limite y estado.
- Folio: `FolioService`, consecutivo por serie+anio con bloqueo de fila. Estacion `T.M.M./RR.HH./<clave>/00001/2026`, zona `TM/UAI/CGGIF/DGTZO/00001/2026` (config/oficios.php). `fijarUltimo()` continua la numeracion historica.
- Roles (iguales al Dashboard): Jefe de Zona/Administrador gestionan; Edificio solo lee; Estacion registra y ve solo la suya (lo ajeno = 404); Personal sin acceso hasta el turnado (fase 2).
- Sin registro publico: las cuentas llegaran del portal (fase 3).

## Pendiente
- Fase 2: turnado, vencimientos y avisos a Tickets.
- Fase 3: portal (subsistemas, SSO, aprovisionamiento HMAC), calendario, `EcosystemUrl` de Tickets, tutoriales.
- Fase 4: despliegue en el VPS (oficios.zonaorientetm.tech).
- Cargar estaciones y claves de folio (tabla `estaciones`) y el ultimo consecutivo vigente.

## Pruebas
`php artisan test` (SQLite en memoria).
