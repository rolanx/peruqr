INSERT INTO admin_usuarios (correo, password_hash, nombre, estado)
VALUES (
  'admin@peruqr.com',
  '$2b$12$Wf3UoCJQfVpV8A81bj1FOOhFioFvpdFUjfqSVGNthq0nQcesnpZZ2',
  'Administrador General',
  'activo'
);
-- Login:
-- Usuario: admin@peruqr.com
-- Contraseña: Raken@2026

-- ------------------------------------------------------------
-- -------------------------------------------------------------

-- TEMPLATES DISPONIBLES (Persona):
-- halloween, romantico, navidad

-- TEMPLATES DISPONIBLES (Negocio):
-- general, minimal, noche

-- -------------------------------------------------------------
-- -------------------------------------------------------------


INSERT INTO qrs_personas 
(codigo_qr, titulo, subtitulo, descripcion, template, estado)
VALUES
('A45BL4', 'Feliz cumple María', 'Tu sorpresa especial', 'Con mucho cariño para ti ❤️', 'halloween', 'activo');

INSERT INTO slugs (slug, tipo, codigo_qr, is_activo)
VALUES ('maria-15anos', 'persona', 'A45BL4', 1);

INSERT INTO negocios 
(codigo_qr, nombre, descripcion, whatsapp, telefono, template, estado)
VALUES
('B99KQ2', 'Panadería Dulce Amanecer', 'Pan artesanal y postres caseros', '51910203040', '012345678', 'general', 'activo');

INSERT INTO slugs (slug, tipo, codigo_qr, is_activo)
VALUES ('panaderia-dulce-amanecer', 'negocio', 'B99KQ2', 1);