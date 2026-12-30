# Casos de uso (ajustado)

Respecto del diagrama del enunciado hice estos ajustes: Auditoría también consulta el expediente de su sede (CU01), CU05 verifica permisos,
el operador usa CU02 para reenviar lo devuelto y CU03/CU04 excluyen las solicitudes propias.

![casos_de_uso](casos_de_uso.png)

```mermaid
flowchart LR
  O([Operador])
  P([Supervisor])
  A([Auditoría])
  subgraph S[Sistema de gestión / Informe]
    CU01((CU01 Ver expediente))
    CU02((CU02 Enviar o reenviar solicitud))
    CU03((CU03 Emitir informe))
    CU04((CU04 Devolver solicitud))
    CU05((CU05 Consultar resumen))
    CU06((CU06 Verificar permisos))
    CU07((CU07 Exportar CSV))
  end
  O --- CU01
  O --- CU02
  P --- CU01
  P --- CU03
  P --- CU04
  A --- CU01
  A --- CU05
  CU01 -. include .-> CU06
  CU02 -. include .-> CU06
  CU03 -. include .-> CU06
  CU04 -. include .-> CU06
  CU05 -. include .-> CU06
  CU07 -. extend .-> CU05
```
