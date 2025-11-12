<?php
/**
 * Modelo para las acciones del Administrador.
 * Interactúa con las tablas 'medico' y 'paciente' para el CRUD.
 */

class AdminModel {
    private $connection;

    // Constructor: recibe la conexión
    public function __construct($connection) {
        $this->connection = $connection;
    }

    // --- FUNCIONES CRUD DE MÉDICOS (ADMIN) ---

    /**
     * Registra un nuevo MEDICO en la base de datos (para el Admin)
     * MODIFICADO: Añadidos $telefono y $disponibilidad
     */
    public function registrarMedico($nombre, $apellidoPaterno, $apellidoMaterno, $correo, $pass_hash, $especialidad, $cedula, $telefono, $disponibilidad) {
        $sql = "INSERT INTO medico (nombre, apellidoPaterno, apellidoMaterno, correo, passwordHash, especialidad, cedulaProfesional, telefono, disponibilidad) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

        try {
            $statement = $this->connection->prepare($sql);
            // s = string (9 veces)
            $statement->bind_param("sssssssss", $nombre, $apellidoPaterno, $apellidoMaterno, $correo, $pass_hash, $especialidad, $cedula, $telefono, $disponibilidad);
            $exito = $statement->execute();
            $statement->close();
            return $exito;
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }

    /**
     * Obtiene TODOS los médicos (activos e inactivos) para el panel de Admin.
     * MODIFICADO: Añadido telefono y disponibilidad
     */
    public function getMedicosParaAdmin() {
        $sql = "SELECT idMedico, nombre, apellidoPaterno, especialidad, cedulaProfesional, correo, estado, telefono, disponibilidad 
                FROM medico
                ORDER BY apellidoPaterno ASC, nombre ASC";
        $result = $this->connection->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * Obtiene los datos de un médico específico para editarlo.
     * MODIFICADO: Añadidos telefono y disponibilidad
     */
    public function getMedicoEspecifico($idMedico) {
        $sql = "SELECT idMedico, nombre, apellidoPaterno, apellidoMaterno, correo, 
                       especialidad, cedulaProfesional, estado, telefono, disponibilidad 
                FROM medico 
                WHERE idMedico = ? 
                LIMIT 1";
        
        try {
            $statement = $this->connection->prepare($sql);
            $statement->bind_param("i", $idMedico);
            $statement->execute();
            $result = $statement->get_result();
            $statement->close();
            return $result->fetch_assoc();
        } catch (mysqli_sql_exception $e) {
            return null;
        }
    }
    
    /**
     * Actualiza los datos de un médico específico.
     * MODIFICADO: Añadidos $telefono y $disponibilidad, y CORREGIDO el bloque 'else'.
     */
    public function updateDatosMedico($idMedico, $nombre, $apellidoPaterno, $apellidoMaterno, $correo, $especialidad, $cedula, $estado, $password, $telefono, $disponibilidad) {
        
        try {
            // Si el campo de contraseña no está vacío, actualizamos el hash
            if (!empty($password)) {
                $pass_hash = password_hash($password, PASSWORD_BCRYPT);
                $sql = "UPDATE medico SET 
                            nombre = ?, 
                            apellidoPaterno = ?, 
                            apellidoMaterno = ?, 
                            correo = ?, 
                            especialidad = ?, 
                            cedulaProfesional = ?, 
                            estado = ?,
                            telefono = ?,
                            disponibilidad = ?,
                            passwordHash = ? 
                        WHERE idMedico = ?";
                $statement = $this->connection->prepare($sql);
                // s(7), i(1), s(2), s(1), i(1)
                $statement->bind_param("ssssssisssi", $nombre, $apellidoPaterno, $apellidoMaterno, $correo, $especialidad, $cedula, $estado, $telefono, $disponibilidad, $pass_hash, $idMedico);
            } else {
                // Si la contraseña está vacía, no la actualizamos
                $sql = "UPDATE medico SET 
                            nombre = ?, 
                            apellidoPaterno = ?, 
                            apellidoMaterno = ?, 
                            correo = ?, 
                            especialidad = ?, 
                            cedulaProfesional = ?, 
                            estado = ?,
                            telefono = ?,
                            disponibilidad = ?
                        WHERE idMedico = ?";
                $statement = $this->connection->prepare($sql);
                 // s(6), i(1), s(2), i(1) -> Total "ssssssisii"
                $statement->bind_param("ssssssisii", $nombre, $apellidoPaterno, $apellidoMaterno, $correo, $especialidad, $cedula, $estado, $telefono, $disponibilidad, $idMedico);
            }
            
            $exito = $statement->execute();
            $statement->close();
            return $exito;
            
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }
    
    /**
     * Cambia el estado de un médico (Activo/Inactivo).
     */
    public function actualizarEstadoMedico($idMedico, $nuevoEstado) {
        $estadoValidado = ($nuevoEstado == 1) ? 1 : 0;
        $sql = "UPDATE medico SET estado = ? WHERE idMedico = ?";
        
        try {
            $statement = $this->connection->prepare($sql);
            $statement->bind_param("ii", $estadoValidado, $idMedico);
            $exito = $statement->execute();
            $statement->close();
            return $exito;
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }


    // --- FUNCIONES CRUD DE PACIENTES (ADMIN) ---

    /**
     * Obtiene TODOS los pacientes (para el panel de Admin)
     */
    public function getPacientesParaAdmin() {
        $sql = "SELECT idPaciente, nombre, apellidoPaterno, correo, telefono, estado 
                FROM paciente
                ORDER BY apellidoPaterno ASC, nombre ASC";
        $result = $this->connection->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Obtiene los datos de un paciente específico para editarlo (versión Admin)
     */
    public function getPacienteEspecifico($idPaciente) {
        $sql = "SELECT idPaciente, nombre, apellidoPaterno, apellidoMaterno, correo, 
                       telefono, diagnostico, estado 
                FROM paciente 
                WHERE idPaciente = ? 
                LIMIT 1";
        
        try {
            $statement = $this->connection->prepare($sql);
            $statement->bind_param("i", $idPaciente);
            $statement->execute();
            $result = $statement->get_result();
            $statement->close();
            return $result->fetch_assoc();
        } catch (mysqli_sql_exception $e) {
            return null;
        }
    }

    /**
     * Actualiza los datos de un paciente (versión Admin)
     */
    public function adminUpdateDatosPaciente($idPaciente, $nombre, $apellidoPaterno, $apellidoMaterno, $correo, $telefono, $diagnostico, $estado, $password) {
        
        try {
            if (!empty($password)) {
                $pass_hash = password_hash($password, PASSWORD_BCRYPT);
                $sql = "UPDATE paciente SET 
                            nombre = ?, apellidoPaterno = ?, apellidoMaterno = ?, 
                            correo = ?, telefono = ?, diagnostico = ?, 
                            estado = ?, passwordHash = ? 
                        WHERE idPaciente = ?";
                $statement = $this->connection->prepare($sql);
                $statement->bind_param("ssssssisi", $nombre, $apellidoPaterno, $apellidoMaterno, $correo, $telefono, $diagnostico, $estado, $pass_hash, $idPaciente);
            } else {
                $sql = "UPDATE paciente SET 
                            nombre = ?, apellidoPaterno = ?, apellidoMaterno = ?, 
                            correo = ?, telefono = ?, diagnostico = ?, estado = ? 
                        WHERE idPaciente = ?";
                $statement = $this->connection->prepare($sql);
                $statement->bind_param("ssssssii", $nombre, $apellidoPaterno, $apellidoMaterno, $correo, $telefono, $diagnostico, $estado, $idPaciente);
            }
            
            $exito = $statement->execute();
            $statement->close();
            return $exito;
            
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }

    /**
     * Cambia el estado de un paciente (Activo/Inactivo).
     */
    public function actualizarEstadoPaciente($idPaciente, $nuevoEstado) {
        $estadoValidado = ($nuevoEstado == 1) ? 1 : 0;
        $sql = "UPDATE paciente SET estado = ? WHERE idPaciente = ?";
        
        try {
            $statement = $this->connection->prepare($sql);
            $statement->bind_param("ii", $estadoValidado, $idPaciente);
            $exito = $statement->execute();
            $statement->close();
            return $exito;
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }

    // --- INICIO DE NUEVAS FUNCIONES (CRUD Actividades - RFN-07) ---

    /**
     * Obtiene TODAS las actividades del catálogo
     * @return array
     */
    public function getActividades() {
        $sql = "SELECT idActividad, nombre, tipo, descripcion, frecuencia 
                FROM actividad
                ORDER BY tipo, nombre ASC";
        $result = $this->connection->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Registra una nueva actividad en el catálogo
     * @return bool
     */
    public function registrarActividad($nombre, $tipo, $descripcion, $frecuencia) {
        $sql = "INSERT INTO actividad (nombre, tipo, descripcion, frecuencia) 
                VALUES (?, ?, ?, ?)";
        try {
            $statement = $this->connection->prepare($sql);
            $statement->bind_param("ssss", $nombre, $tipo, $descripcion, $frecuencia);
            $exito = $statement->execute();
            $statement->close();
            return $exito;
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }

    /**
     * Obtiene los datos de una actividad específica para editarla
     * @return array|null
     */
    public function getActividadEspecifica($idActividad) {
        $sql = "SELECT idActividad, nombre, tipo, descripcion, frecuencia 
                FROM actividad 
                WHERE idActividad = ? 
                LIMIT 1";
        try {
            $statement = $this->connection->prepare($sql);
            $statement->bind_param("i", $idActividad);
            $statement->execute();
            $result = $statement->get_result();
            $statement->close();
            return $result->fetch_assoc();
        } catch (mysqli_sql_exception $e) {
            return null;
        }
    }

    /**
     * Actualiza los datos de una actividad específica.
     * @return bool
     */
    public function updateActividad($idActividad, $nombre, $tipo, $descripcion, $frecuencia) {
        $sql = "UPDATE actividad SET 
                    nombre = ?, 
                    tipo = ?, 
                    descripcion = ?, 
                    frecuencia = ?
                WHERE idActividad = ?";
        try {
            $statement = $this->connection->prepare($sql);
            $statement->bind_param("ssssi", $nombre, $tipo, $descripcion, $frecuencia, $idActividad);
            $exito = $statement->execute();
            $statement->close();
            return $exito;
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }
    // --- FIN DE NUEVAS FUNCIONES ---
}
?>