=== Sercon WhatsApp Clínica ===
Contributors: clinicasercon
Tags: whatsapp, clinica, chat, citas, salud
Requires at least: 5.6
Tested up to: 6.7
Requires PHP: 7.2
Stable tag: 2.1.2
License: GPLv2 or later

Botón flotante de WhatsApp con animación médica y mensaje automático para Clínica Sercon (+51 925 178 210).

== Descripción ==

* Botón flotante con animación de latido (heartbeat), ondas de pulso e íconos que alternan: WhatsApp → corazón con electrocardiograma → cruz médica.
* Etiqueta flotante "¿Necesitas una cita?" y notificación roja para llamar la atención.
* Ventana tipo chat con línea de electrocardiograma animada, indicador "escribiendo..." y saludo automático.
* Se abre sola tras X segundos (una vez por sesión).
* Menú de opciones rápidas: Reservar cita, Especialidades, Resultados, Precios/seguros y Emergencia (resaltada en rojo). Cada opción abre WhatsApp con el texto ya escrito.
* Campo para escribir la consulta libre.
* Horario de atención: muestra "En línea" o "Fuera de horario" con mensaje personalizado.
* Colores, textos, posición (izquierda/derecha) y dispositivos configurables.
* Medición de conversiones: GA4 (gtag), Google Tag Manager (dataLayer) y Meta Pixel (evento Contact).
* Formulario de cita: nombre, especialidad, fecha, turno, modalidad y comentario. El mensaje llega ordenado a WhatsApp.
* Consulta virtual (videollamada) desde el mismo formulario.
* Orientación por síntomas: sugiere la especialidad; los síntomas graves muestran alerta de Emergencia con SAMU 106.
* Preparación para exámenes: indicaciones por examen y botón para agendarlo.
* Casilla obligatoria de Política de Privacidad (Ley N.° 29733).
* Mensaje de salida "¿Te ayudamos a reservar tu cita?" (una vez por sesión).
* Saludo según la hora: "¡Buenos días! ☀️", "¡Buenas tardes! 🌤️" o "¡Buenas noches! 🌙".
* Avisos de actividad real y anónima: "🗓️ Alguien solicitó una cita en Pediatría · hace 12 min" y total semanal. Solo se guarda tipo, especialidad y hora.
* Calificación y opiniones de Google dentro del chat (solo datos reales que ingresa la clínica).
* Sacudida suave del botón cuando el visitante no interactúa (máx. 3 veces).
* Shortcode: [sercon_whatsapp text="Reservar cita" msg="Hola, quiero una cita"]
* Accesible (teclado, ESC, aria) y respeta "reducir movimiento".

== Instalación ==

1. En WordPress ve a Plugins › Añadir nuevo › Subir plugin y sube sercon-whatsapp-clinic.zip.
2. Activa el plugin.
3. Ve al menú "WhatsApp Clínica" para ajustar textos, colores, horario y logo.
4. Revisa que la zona horaria en Ajustes › Generales sea "Lima".

== Changelog ==

= 2.1.2 =
* Corregido: los emojis del mensaje aparecían como "�" en WhatsApp Web/Escritorio. Ahora el texto que se envía a WhatsApp va sin emojis (se conservan tildes, ñ y negritas).

= 2.1.1 =
* Logo oficial de Clínica Sercon como imagen del chat (se puede cambiar en Ajustes › Logo / foto).

= 2.1.0 =
* Nuevo: saludo según la hora ({saludo}).
* Nuevo: avisos de actividad real y anónima.
* Nuevo: calificación y opiniones de Google.
* Nuevo: sacudida del botón por inactividad.

= 2.0.0 =
* Nuevo: formulario de cita con mensaje ordenado.
* Nuevo: consulta virtual (videollamada).
* Nuevo: orientación por síntomas con alerta de emergencia.
* Nuevo: preparación para exámenes.
* Nuevo: casilla de Política de Privacidad (Ley N.° 29733).
* Nuevo: mensaje de salida.
* Las opciones del menú aceptan acciones: #cita, #virtual, #sintomas, #examenes. Al actualizar desde 1.x se agregan automáticamente.

= 1.2.0 =
* Botón flotante y shortcode con el logotipo oficial de WhatsApp (más grande y centrado).

= 1.1.0 =
* Estilos blindados: el tema de WordPress ya no deforma el botón de cerrar, el botón de enviar, el campo de texto ni el botón flotante.
* Botón de cerrar con ícono vectorial (círculo perfecto).
* Responsive mejorado: escritorio, tablet, móvil (chat a todo el ancho), móviles pequeños (320px) y móvil horizontal.
* El campo de texto usa 16px en móvil para que iPhone no haga zoom al escribir.

= 1.0.0 =
* Versión inicial.
