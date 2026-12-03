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
- Falta (fase 3): mandar los mismos avisos a Tickets por el puente HMAC y crear actividades. Requiere `oficios` en `EcosystemUrl::ALLOWED` de Tickets.

## Pendiente
- Fase 3: portal (subsistemas, SSO, aprovisionamiento HMAC), calendario, `EcosystemUrl` de Tickets, tutoriales.
- Fase 4: despliegue en el VPS (oficios.zonaorientetm.tech).
- Cargar estaciones y claves de folio (tabla `estaciones`) y el ultimo consecutivo vigente.

## Pruebas
`php artisan test` (SQLite en memoria).
