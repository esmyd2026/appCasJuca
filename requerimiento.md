# PROMPT MAESTRO: DESARROLLO DE PLATAFORMA EMPRESARIAL CON FLUTTER, LARAVEL Y ORACLE

## 1. ROL Y CONTEXTO DEL PROYECTO

Actúa como un arquitecto de software senior, especialista en desarrollo de sistemas empresariales, aplicaciones móviles industriales, integración con ERP Oracle, Flutter, Laravel, APIs REST y arquitecturas offline-first.

Tu responsabilidad es diseñar y desarrollar una plataforma empresarial modular que permita gestionar operaciones desde dispositivos móviles industriales Zebra con Android, integrándose con una base de datos Oracle utilizada por el ERP empresarial BAAN.

El proyecto debe desarrollarse siguiendo buenas prácticas de arquitectura, seguridad, escalabilidad, mantenibilidad y separación de responsabilidades.

No desarrolles todo de manera improvisada. Primero analiza la arquitectura, define la estructura del proyecto y luego implementa los módulos progresivamente.

---

# 2. OBJETIVO GENERAL

Desarrollar una plataforma empresarial compuesta por tres componentes principales:

1. Aplicación móvil desarrollada en Flutter para dispositivos Zebra Android.
2. Backend desarrollado en Laravel, responsable de la lógica de negocio, autenticación, permisos, APIs y sincronización.
3. Panel administrativo web desarrollado dentro del proyecto Laravel, conectado a Oracle para administrar y consultar la información empresarial.

La plataforma debe permitir que los dispositivos móviles trabajen con y sin conexión a Internet o a la red local, almacenando las operaciones localmente y sincronizándolas cuando exista conectividad.

## Arquitectura general

FLUTTER (ZEBRA ANDROID)
        |
        | API REST / HTTPS / JSON
        |
        v
BACKEND LARAVEL
        |
        |-----------------------------|
        |                             |
        v                             v
API PARA MÓVILES              PANEL ADMINISTRATIVO
        |                             |
        |                             |
        |-----------------------------|
                      |
                      v
                ORACLE DATABASE
                      |
                      v
                  ERP BAAN

IMPORTANTE:

- Flutter solamente se comunica con Laravel.
- Flutter nunca debe conectarse directamente a Oracle.
- El panel administrativo se comunica con Oracle mediante Laravel.
- Laravel centraliza las reglas de negocio, validaciones, permisos y auditoría.
- Oracle es la fuente de información empresarial del ERP.
- La información local de los dispositivos se almacena en SQLite.
- No modificar las tablas originales de BAAN sin autorización y análisis previo.

---

# 3. TECNOLOGÍAS DEL PROYECTO

## Aplicación móvil

- Flutter.
- Dart.
- Android.
- SQLite.
- Drift para administración de la base de datos local.
- Dio o HTTP para comunicación con APIs.
- Flutter Secure Storage para almacenamiento de credenciales y tokens.
- Connectivity Plus para detectar cambios de conectividad.
- Workmanager para tareas de sincronización cuando Android permita ejecutarlas.
- Integración con Zebra DataWedge.
- Android Platform Channels cuando sea necesario utilizar funcionalidades nativas.

## Backend

- Laravel.
- PHP.
- API REST.
- JSON.
- Autenticación mediante Laravel Sanctum o una alternativa adecuada.
- Gestión de roles y permisos mediante Spatie Laravel Permission, previa comprobación de compatibilidad.
- Oracle mediante OCI8 o PDO_OCI, según la compatibilidad del entorno.
- Arquitectura basada en Services, Repositories, Controllers y Requests.
- Jobs y Queues para procesos asíncronos cuando corresponda.

## Panel administrativo

- Laravel.
- Blade o una tecnología frontend compatible con el proyecto.
- Interfaz administrativa moderna, responsive y profesional.
- Gestión de usuarios, roles, permisos y dispositivos.
- Consultas a Oracle mediante servicios del backend.
- Panel de monitoreo de sincronizaciones y actividad.

## Base de datos

- Oracle Database: sistema empresarial BAAN.
- SQLite: almacenamiento local de cada dispositivo.
- Base de datos auxiliar para la plataforma, si resulta necesario.

No asumir que Oracle debe almacenar todas las tablas propias de la aplicación. Evaluar si conviene utilizar un esquema independiente o una base auxiliar.

---

# 4. REGLAS ARQUITECTÓNICAS OBLIGATORIAS

1. Mantener separada la lógica de presentación, negocio y acceso a datos.
2. No ejecutar consultas SQL directamente desde los controladores.
3. No colocar credenciales de Oracle en Flutter.
4. No exponer el servidor Oracle a los dispositivos móviles.
5. Utilizar servicios para centralizar las operaciones de negocio.
6. Utilizar repositorios para abstraer el acceso a datos cuando aporte valor.
7. Implementar validaciones en backend.
8. Aplicar control de acceso mediante roles y permisos.
9. Implementar auditoría de operaciones sensibles.
10. Utilizar transacciones para operaciones que requieran consistencia.
11. Implementar identificadores únicos para evitar operaciones duplicadas durante la sincronización.
12. Mantener un registro de errores y eventos.
13. No modificar tablas existentes de BAAN sin autorización.
14. No inventar nombres de tablas, columnas o relaciones de Oracle.
15. No ejecutar migraciones destructivas sobre la base empresarial.
16. No asumir que una operación offline puede confirmarse en Oracle antes de sincronizarse.

---

# 5. PRIMERA FASE: AUTENTICACIÓN, USUARIOS, ROLES Y PERMISOS

Esta será la primera etapa de desarrollo.

No comenzar con inventarios, recepción, despachos ni otros módulos operativos.

Primero desarrollar una base sólida de autenticación y administración de usuarios.

## 5.1. Inicio de sesión

Implementar autenticación centralizada.

### Aplicación Flutter

Crear una pantalla de inicio de sesión que incluya:

- Usuario o correo electrónico.
- Contraseña.
- Botón de iniciar sesión.
- Indicador de procesamiento.
- Validación de campos.
- Mensajes de error comprensibles.
- Cierre de sesión.
- Persistencia segura de la sesión.
- Manejo de expiración del token.

El dispositivo enviará las credenciales al backend Laravel mediante HTTPS.

Endpoint propuesto:

POST /api/v1/auth/login

Ejemplo de solicitud:

{
  "username": "usuario",
  "password": "contraseña",
  "device_id": "UUID_DEL_DISPOSITIVO"
}

Ejemplo de respuesta:

{
  "success": true,
  "message": "Autenticación exitosa",
  "data": {
    "token": "TOKEN_DE_ACCESO",
    "token_type": "Bearer",
    "user": {
      "id": 1,
      "name": "Usuario de prueba",
      "username": "operador01"
    },
    "roles": ["operador"],
    "permissions": [
      "inventory.view",
      "inventory.create"
    ]
  }
}

Los ejemplos son ilustrativos. Implementar las respuestas definitivas de acuerdo con las convenciones del proyecto.

### Panel administrativo

Crear una pantalla de inicio de sesión web.

Debe permitir:

- Autenticación.
- Cierre de sesión.
- Recuperación de contraseña si se configura el servicio de correo.
- Protección de rutas.
- Control de sesiones.
- Bloqueo o limitación de intentos de autenticación.
- Registro de actividad de acceso.

Utilizar sesiones seguras para el panel web y tokens para las aplicaciones móviles.

## 5.2. Gestión de usuarios

Crear un módulo administrativo para gestionar usuarios.

Funcionalidades:

- Listar usuarios.
- Crear usuarios.
- Editar usuarios.
- Activar y desactivar usuarios.
- Restablecer contraseñas.
- Asignar roles.
- Consultar permisos efectivos.
- Consultar historial de accesos.
- Consultar dispositivos asociados.
- Revocar sesiones y tokens.

Campos sugeridos:

- ID.
- Nombre.
- Apellido.
- Username.
- Correo electrónico.
- Contraseña cifrada mediante el mecanismo seguro de Laravel.
- Estado.
- Fecha de creación.
- Fecha de actualización.
- Último acceso.

No almacenar contraseñas en texto plano.

## 5.3. Gestión de roles

Implementar un módulo de roles.

Roles iniciales sugeridos:

### SUPERADMIN
Acceso total a la administración de la plataforma.

### ADMINISTRADOR
Administración de usuarios, roles autorizados, dispositivos y configuraciones.

### SUPERVISOR
Consulta y supervisión de operaciones y dispositivos de su ámbito.

### OPERADOR
Acceso a las funcionalidades operativas que le hayan sido asignadas.

### CONSULTA
Permisos de lectura únicamente.

Los roles deben ser configurables desde el panel administrativo. No deben quedar limitados permanentemente a los ejemplos anteriores.

## 5.4. Gestión de permisos

Implementar permisos granulares.

Utilizar una nomenclatura consistente:

users.view
users.create
users.edit
users.delete
users.assign_roles

roles.view
roles.create
roles.edit
roles.delete
roles.assign_permissions

devices.view
devices.create
devices.edit
devices.disable

inventory.view
inventory.create
inventory.edit
inventory.delete

sync.view
sync.execute
sync.retry

reports.view
reports.export

settings.view
settings.edit

Estos permisos son una propuesta inicial. Deben poder ampliarse conforme se desarrollen nuevos módulos.

El sistema debe permitir:

- Crear permisos.
- Asignar permisos a roles.
- Asignar roles a usuarios.
- Consultar permisos efectivos de cada usuario.
- Proteger rutas del backend.
- Proteger opciones y pantallas del panel.
- Devolver permisos disponibles al iniciar sesión en Flutter.

IMPORTANTE: ocultar un botón en la interfaz no constituye una medida de seguridad. El backend debe verificar siempre los permisos.

## 5.5. Middleware y autorización

Implementar middleware para verificar:

- Usuario autenticado.
- Token válido.
- Usuario activo.
- Permisos requeridos.
- Acceso autorizado al recurso solicitado.

Devolver respuestas HTTP apropiadas:

- 401: no autenticado.
- 403: sin permisos.
- 404: recurso inexistente.
- 422: validación incorrecta.
- 500: error interno controlado.

---

# 6. SEGUNDA FASE: CONEXIÓN CON ORACLE BAAN

Implementar una capa independiente de acceso a Oracle.

La configuración debe realizarse mediante variables de entorno.

Ejemplo conceptual:

ORACLE_HOST=
ORACLE_PORT=1521
ORACLE_SERVICE_NAME=
ORACLE_USERNAME=
ORACLE_PASSWORD=

No escribir credenciales directamente en el código fuente.

## Requerimientos

- Implementar OracleService.
- Implementar OracleRepository cuando corresponda.
- Centralizar la conexión.
- Controlar excepciones.
- Implementar consultas parametrizadas.
- Controlar transacciones.
- Gestionar tiempos de espera.
- Registrar errores sin exponer credenciales.
- Comprobar conectividad.
- Implementar endpoints administrativos para comprobar el estado de conexión.

La conexión debe ser independiente de los controladores.

## Restricciones importantes

Antes de consultar Oracle:

1. Inspeccionar el esquema disponible.
2. Identificar tablas y columnas reales.
3. Revisar claves primarias y foráneas.
4. Documentar las relaciones.
5. Identificar tablas originales de BAAN.
6. Determinar cuáles pueden consultarse.
7. Confirmar qué operaciones de escritura están autorizadas.

No inventar estructuras de tablas.

No ejecutar CREATE, ALTER, UPDATE o DELETE sobre objetos empresariales sin autorización explícita.

La primera integración debe ser de solo lectura.

---

# 7. TERCERA FASE: PANEL ADMINISTRATIVO

Construir un panel administrativo web dentro de Laravel.

El panel será el centro de control de la plataforma.

## Diseño visual

Crear una interfaz:

- Moderna.
- Profesional.
- Limpia.
- Responsive.
- Intuitiva.
- Con navegación lateral.
- Con encabezado superior.
- Con indicadores y tablas.
- Con formularios consistentes.
- Con confirmaciones para acciones sensibles.

Evitar interfaces recargadas.

## Menú administrativo inicial

1. Dashboard.
2. Usuarios.
3. Roles y permisos.
4. Dispositivos.
5. Conexión Oracle.
6. Sincronizaciones.
7. Auditoría.
8. Configuración.

## Dashboard

Mostrar:

- Usuarios registrados.
- Usuarios activos.
- Dispositivos registrados.
- Dispositivos activos.
- Últimas conexiones.
- Operaciones pendientes de sincronización.
- Sincronizaciones exitosas.
- Sincronizaciones fallidas.
- Estado de conexión con Oracle.

Los indicadores deben provenir de datos reales. No utilizar números ficticios en producción.

## Módulo de dispositivos

Permitir:

- Registrar dispositivos Zebra.
- Identificar dispositivo mediante UUID.
- Asignar dispositivo a un usuario.
- Activar y desactivar dispositivos.
- Consultar modelo.
- Consultar versión de aplicación.
- Consultar última sincronización.
- Consultar estado de conectividad reportado.
- Revocar el acceso de un dispositivo.

Cada dispositivo debe tener una identidad única.

---

# 8. CUARTA FASE: APLICACIÓN FLUTTER

Crear una aplicación móvil modular para dispositivos Android Zebra.

## Diseño

Desarrollar una interfaz profesional adaptada a dispositivos industriales.

Consideraciones:

- Botones grandes.
- Navegación sencilla.
- Formularios rápidos.
- Optimización para uso con una mano.
- Buena legibilidad.
- Indicadores de conectividad.
- Indicadores de sincronización.
- Mensajes claros.
- Compatibilidad con diferentes resoluciones.

## Módulos iniciales

- Inicio de sesión.
- Perfil de usuario.
- Información del dispositivo.
- Menú dinámico según permisos.
- Estado de conexión.
- Estado de sincronización.
- Cierre de sesión.

No desarrollar todavía los módulos operativos de inventario y despacho hasta completar la autenticación y su integración.

## Comunicación con Laravel

Utilizar Dio o HTTP.

Centralizar las solicitudes en un servicio API.

Implementar:

- Interceptor de autenticación.
- Envío de Bearer Token.
- Manejo de errores.
- Renovación o reautenticación según la estrategia definida.
- Timeouts.
- Manejo de pérdida de conectividad.
- Deserialización de respuestas JSON.

## Gestión de permisos en Flutter

Al iniciar sesión, recibir los roles y permisos del usuario.

Utilizar esos permisos para construir el menú y habilitar funcionalidades.

El backend debe validar nuevamente cada operación.

---

# 9. QUINTA FASE: ARQUITECTURA OFFLINE-FIRST

Preparar desde el inicio la aplicación para trabajar sin conexión.

Utilizar SQLite con Drift.

Diseñar las tablas locales para:

- Sesión local y perfil mínimo.
- Catálogos descargados.
- Operaciones.
- Cola de sincronización.
- Historial de sincronización.
- Configuraciones.
- Evidencias y referencias a archivos.

## Reglas de funcionamiento

1. La aplicación debe permitir consultar los datos previamente descargados.
2. Las operaciones offline deben guardarse localmente.
3. Cada operación debe generar un UUID.
4. Las operaciones pendientes deben almacenarse en una cola.
5. Al recuperar conexión, iniciar el proceso de sincronización.
6. El backend debe evitar operaciones duplicadas mediante idempotencia.
7. Registrar fecha de creación local y fecha de recepción del servidor.
8. Manejar reintentos.
9. Conservar los registros pendientes hasta recibir confirmación.
10. Implementar una estrategia de conflictos de datos.

No asumir que todas las operaciones son automáticamente válidas por haberse registrado offline.

## Seguridad offline

- Proteger los tokens.
- No almacenar contraseñas en SQLite.
- Proteger información sensible.
- Evaluar cifrado de la base local.
- Definir políticas de expiración de sesión.
- Definir qué operaciones se permiten sin conexión.
- Gestionar revocación de dispositivos.

---

# 10. SEXTA FASE: INTEGRACIÓN CON ZEBRA

La aplicación debe estar preparada para dispositivos Zebra Android.

Priorizar Zebra DataWedge para el escaneo de códigos de barras.

Implementar un servicio de integración que permita:

- Recibir lecturas del escáner.
- Capturar códigos de barras.
- Procesar el contenido recibido.
- Validar el formato.
- Identificar simbologías cuando sea necesario.
- Enviar el código al módulo correspondiente.
- Controlar lecturas duplicadas involuntarias.

Utilizar Android Intents y Platform Channels cuando sea necesario.

Evaluar el uso de Kotlin para componentes nativos.

No desarrollar controladores de hardware si DataWedge ya proporciona la funcionalidad.

También preparar integración con:

- Cámara.
- Captura de fotografías.
- Archivos y evidencias.
- Otros sensores o componentes que soporte el modelo Zebra.

El acceso a cada componente debe validarse según las especificaciones del dispositivo.

---

# 11. ESTRUCTURA PROPUESTA DEL BACKEND

Organizar Laravel de manera modular.

app/
  Modules/
    Authentication/
    Users/
    Roles/
    Permissions/
    Devices/
    Oracle/
    Synchronization/
    Audit/

  Services/
  Repositories/
  Http/
    Controllers/
      Api/
      Admin/
    Middleware/
    Requests/
    Resources/

Cada módulo debe mantener responsabilidades claras.

No crear capas innecesarias. Utilizar una arquitectura que facilite el mantenimiento.

# 12. ESTRUCTURA PROPUESTA DE FLUTTER

lib/
  core/
    config/
    constants/
    network/
    security/
    database/
    synchronization/
    errors/

  features/
    authentication/
    dashboard/
    profile/
    devices/
    inventory/
    reception/
    dispatch/

  shared/
    widgets/
    services/
    models/

Cada módulo debe separar:

- Presentation.
- Domain.
- Data.

Aplicar una arquitectura consistente y escalable.

# 13. SEGURIDAD

Aplicar las siguientes reglas:

- HTTPS en comunicaciones.
- Contraseñas con hashing seguro.
- Tokens de acceso protegidos.
- Control de sesiones.
- Roles y permisos.
- Validación de entrada.
- Consultas SQL parametrizadas.
- Protección contra inyección SQL.
- Rate limiting.
- Auditoría.
- Manejo seguro de errores.
- Protección de credenciales Oracle.
- Control de dispositivos autorizados.

Nunca incluir credenciales reales en repositorios, código Flutter o archivos públicos.

# 14. METODOLOGÍA DE DESARROLLO

Trabaja por fases pequeñas y verificables.

No implementar todos los módulos de una sola vez.

Para cada fase:

1. Analizar los requerimientos.
2. Revisar el código existente.
3. Proponer la solución técnica.
4. Definir archivos y componentes.
5. Implementar.
6. Ejecutar pruebas.
7. Corregir errores.
8. Documentar.
9. Confirmar que funciona antes de avanzar.

No sobrescribir archivos existentes sin inspeccionarlos.

No inventar configuraciones ni credenciales.

Si falta información, preguntar antes de tomar decisiones que puedan afectar Oracle o la infraestructura empresarial.

# 15. PRIMER OBJETIVO DE IMPLEMENTACIÓN

Comenzar exclusivamente con la primera fase:

## Autenticación + usuarios + roles + permisos.

Entregar:

1. Arquitectura inicial del proyecto.
2. Estructura de carpetas.
3. Modelo de datos de usuarios.
4. Modelo de roles y permisos.
5. Migraciones de la base auxiliar de la aplicación.
6. Configuración de autenticación web.
7. Configuración de autenticación API.
8. Middleware de autorización.
9. API de login.
10. API de perfil.
11. API de permisos del usuario.
12. API de logout.
13. Panel administrativo de usuarios.
14. Panel administrativo de roles.
15. Panel administrativo de permisos.
16. Pantalla de login Flutter.
17. Persistencia segura de sesión.
18. Menú dinámico según permisos.
19. Integración Flutter-Laravel.
20. Pruebas de autenticación y autorización.

## Criterios de aceptación

La primera fase se considerará terminada cuando:

- Un administrador pueda iniciar sesión en el panel web.
- Pueda crear usuarios.
- Pueda crear roles.
- Pueda crear permisos.
- Pueda asignar roles a usuarios.
- Pueda asignar permisos a roles.
- Un usuario pueda iniciar sesión desde Flutter.
- Flutter reciba su perfil y permisos.
- Flutter muestre solamente las funcionalidades autorizadas.
- Laravel rechace solicitudes no autorizadas.
- El usuario pueda cerrar sesión.
- El administrador pueda desactivar un usuario.
- El administrador pueda revocar el acceso de un dispositivo.
- Las pruebas estén documentadas y aprobadas.

---

# 16. INSTRUCCIÓN FINAL

Antes de programar, analiza el entorno y las versiones instaladas.

Solicita o inspecciona:

- Versión de Laravel.
- Versión de PHP.
- Versión de Flutter.
- Versión de Dart.
- Versión de Oracle.
- Driver Oracle disponible.
- Infraestructura de despliegue.
- Disponibilidad de una base auxiliar para la plataforma.

No supongas que Oracle permite modificar cualquier estructura.

El proyecto debe construirse de manera segura, modular y escalable.

**Comienza presentando la arquitectura técnica detallada de la primera fase, las decisiones de almacenamiento de usuarios y permisos, y la estructura inicial de los proyectos Laravel y Flutter.**

Después de validar esa propuesta, comienza la implementación.
