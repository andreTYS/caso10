# Clases (ajustado)

`Sala`, `Sensor`, `Lectura`, `Resultado`, `DetalleInforme` y `Confirmacion` se guardan como tablas
(ver `sql/01_esquema.sql`); en mi solución el repositorio las maneja sin clases PHP propias. Añadí `Mediana` y `Reloj`.

![clases](clases.png)

```mermaid
classDiagram
  class Controlador {
    +atender(metodo, ruta)
    -enviar()
    -confirmar()
    -devolver()
    -verResultado()
  }
  class ServicioInforme {
    +validarAlcance(cuenta, informe, roles)
    +resolverRama(lecturas)
    +enviar()
    +confirmar()
    +devolver()
  }
  class Repositorio {
    <<interface>>
    +transaccion(operacion)
    +bloquearSala(id)
    +bloquear(id)
    +buscarClave(clave)
    +guardar(resultado)
  }
  class RepositorioPDO {
    -conexion PDO
    +expediente(id)
    +resumen(sede, desde, hasta)
  }
  class Cuenta {
    +int id
    +Rol rol
    +int sedeId
  }
  class Informe {
    +int id
    +int salaId
    +int sedeId
    +int autorId
    +int version
    +Estado estado
  }
  class Mediana {
    +int doble
    +de(valores) Mediana
    +fueraDeRango() bool
    +decimal() string
  }
  class Sensor {
    +int id
    +string codigo UNIQUE por sala
    +bool activo
  }
  class Lectura {
    +int id
    +int version
    +int humedad
  }
  class Resultado {
    +int informeId UNIQUE
    +decimal mediana
    +bool alerta
  }
  class DetalleInforme {
    +int humedad
    +bool incluido
    +int origenId
  }
  class Confirmacion {
    +string clave UNIQUE
    +string huella
    +int cuentaId
    +int resultadoId
  }
  class Reporte {
    <<abstract>>
    +filtrar(sede, desde, hasta)
    +totales(filas)
    +renderizar(filas)*
  }
  Controlador ..> ServicioInforme
  Controlador ..> Reporte
  ServicioInforme ..> Repositorio
  ServicioInforme ..> Informe
  ServicioInforme ..> Mediana
  Repositorio <|.. RepositorioPDO
  Cuenta "1" --> "0..*" Informe : autor
  Cuenta "1" --> "0..*" Confirmacion
  Informe "1" --> "1..*" Lectura
  Sensor "1" --> "0..*" Lectura
  Informe "1" --> "0..1" Resultado
  Informe "1" --> "0..*" DetalleInforme
  Lectura "1" --> "0..1" DetalleInforme : origen
  Informe "1" --> "0..*" Confirmacion
  Reporte <|-- ReporteHTML
  Reporte <|-- ReporteCSV
```
