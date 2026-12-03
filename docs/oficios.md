# Oficios y correspondencia (Tren Maya, Zona Oriente)

Sistema independiente del ecosistema (como Tickets y Dashboard). Plan completo en el plan de trabajo de 2026-12-03.

## Fase 1 (hecha)
- Oficios emitidos (folio automatico) y recibidos (numero externo), con adjunto, fecha limite y estado.
- Folio: `FolioService`, consecutivo por serie+anio con bloqueo de fila. Estacion `T.M.M./RR.HH./<clave>/00001/2026`, zona `TM/UAI/CGGIF/DGTZO/00001/2026` (config/oficios.php). `fijarUltimo()` continua la numeracion historica.
- Roles (iguales al Dashboard): Jefe de Zona/Administrador gestionan; Edificio solo lee; Estacion registra y ve solo la suya (lo ajeno = 404); Personal sin acceso hasta el turnado (fase 2).
- Sin registro publico: las cuentas llegaran del portal (fase 3).

## Fase 2 (hecha)
- Turnado a uno o varios usuarios con instrucciones (`TurnadoService`). Jefatura turna a cualquiera; Estacion solo a su gente (el servidor revalida los ids). Quien recibe un turno ve el oficio y lo marca atendido; cuando todos atienden, el oficio queda atendido.
- Avisos dentro del sistema (canal database, pantalla /avisos y contador en el menu): al turnar y por vencimiento.
- Vencimientos: `php artisan oficios:avisar-vencimientos [--simular]`, programado diario 08:00. Avisa a 3 dias, el dia y el primer dia vencido; una sola vez por tipo (tabla `oficio_avisos`); a turnados pendientes y a quien lo registro, solo cuentas activas.

## Fase 3 (parcial)
Hecho en Oficios:
- Puente con el portal (`/interno/portal/*`, firmado HMAC, mismo formato que Tickets/Dashboard): catalogo (roles y estaciones), alta/baja/cambio de rol de cuentas por `portal_user_id`, listado sin datos sensibles. Sin `ECOSISTEMA_PUENTE_SECRETO_PORTAL` las rutas no existen (404). Correo ya existente = 409 sin tocar esa cuenta. No se puede dar de baja a la ultima jefatura activa. Una baja cierra la sesion en la siguiente peticion.
- La cuenta se crea con la MISMA contrasena (hash bcrypt del portal). Sin registro publico.
Hecho fuera de este repo (ramas locales, sin push):
- Portal `feature/oficios-subsistema`: entrada `oficios` en `config/subsistemas.php`, URL y secreto del puente; apagado hasta definir `SUBSISTEMA_OFICIOS_URL`.
- Tickets `feature/oficios-url`: `/oficios` y `/avisos` permitidos en `EcosystemUrl`.

Para encenderlo: mismo secreto en `PORTAL_PUENTE_SECRETO_OFICIOS` (portal) y `ECOSISTEMA_PUENTE_SECRETO_PORTAL` (Oficios), y definir las URLs en el portal.

## Pendiente
- Portal: el formulario de aprobacion solo pide estacion para el rol Estacion en Dashboard; falta extenderlo a `oficios` (vistas `users/_access-fields` y `access-wizard`, `ApproveUserRequest`). Sin eso, aprobar una cuenta Estacion de Oficios da 422.
- Inicio unico (SSO) con el portal: por ahora se entra con la misma contrasena.
- Avisos hacia Tickets: Tickets solo acepta avisos del Dashboard (`test_only_the_dashboard_may_send_notices`); hay que permitir `oficios` como origen y su equipo para actividades.
- Calendario: capa de oficios por vencer.
- Tutoriales del portal.
- Fase 4: despliegue en el VPS (oficios.zonaorientetm.tech).
- Cargar estaciones y claves de folio (tabla `estaciones`) y el ultimo consecutivo vigente.

## Pruebas
`php artisan test` (SQLite en memoria).
