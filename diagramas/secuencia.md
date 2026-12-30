# Secuencia CU03: emitir informe (ajustado)

![secuencia](secuencia.png)

```mermaid
sequenceDiagram
  participant N as Navegador
  participant C as Controlador
  participant S as ServicioInforme
  participant R as RepositorioPDO
  participant M as MySQL
  N->>C: POST /informe/confirmar (csrf, clave, versión)
  C->>S: confirmar(cuenta, informe, versión, clave)
  S->>R: informe(id)
  R->>M: SELECT sede y autor
  break rol, sede o autor sin permiso
    S-->>N: 403, sin cambios
  end
  S->>R: transaccion()
  R->>M: BEGIN (READ COMMITTED)
  R->>M: SELECT sala FOR UPDATE (aquí espera la segunda petición)
  R->>M: SELECT informe FOR UPDATE
  S->>R: cuenta(id) y buscarClave(clave), vuelve a validar el permiso
  break misma clave, cuenta y huella
    R->>M: COMMIT sin escrituras
    C-->>N: 303 al comprobante original
  end
  break clave con otro contenido, versión antigua o estado distinto de en_revision
    R->>M: ROLLBACK
    C-->>N: 409
  end
  S->>R: bloquearLecturas(informe, versión)
  R->>M: SELECT lecturas y sensores FOR UPDATE
  break menos de 3 sensores activos
    R->>M: ROLLBACK
    C-->>N: 409
  end
  alt mediana entre 40 y 60
    S->>R: guardar(dentro de rango)
  else fuera del intervalo
    S->>R: guardar(con alerta)
  end
  R->>M: INSERT resultado y detalle, UPDATE informe (versión + 1)
  R->>M: INSERT historial y confirmación (clave)
  alt falla de escritura
    R->>M: ROLLBACK
    C-->>N: 500, sin cambios
  else éxito
    R->>M: COMMIT
    C-->>N: 303 /resultado?clave=...
  end
```
