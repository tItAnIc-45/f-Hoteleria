-- Solo si ya tenías la base importada antes de esta versión (agrega la habitación elegida a cada reserva).
USE terral;
ALTER TABLE reservas
  ADD COLUMN habitacion_id INT UNSIGNED NULL AFTER estancia_id,
  ADD CONSTRAINT fk_reservas_habitacion FOREIGN KEY (habitacion_id) REFERENCES habitaciones(id) ON DELETE SET NULL;

-- Casona Sillar admite 3 huéspedes (antes 4)
UPDATE estancias SET capacidad = 3 WHERE id = 3;
