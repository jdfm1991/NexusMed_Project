Perfecto. **Opción A confirmada: diagramas en Mermaid.** Con esto entramos a la **última sub-fase de Fase 1**, que cierra el modelado conceptual y deja todo listo para Fase 2 (diseño de base de datos PostgreSQL).

---

# SUB-ENTREGA 1.3 — Reglas de negocio consolidadas, relaciones cruzadas y validación de límites

## 1. Objetivo de la sub-fase

Consolidar en un solo lugar:
- Las **relaciones cruzadas** entre los 8 bounded contexts.
- Las **reglas de negocio** de todos los contextos (RN-ID, RN-PA, RN-CA, RN-BI, RN-FI, RN-PY, RN-IN, RN-RA).
- La **validación de los límites** (L-01 a L-10) contra las relaciones reales.
- Las **decisiones pendientes** que quedan para Fase 2.
- El **diagrama global** en Mermaid.

Esta entrega **cierra la Fase 1**. No hay tablas ni código; es el mapa conceptual definitivo.

## 2. Análisis técnico y funcional

### 2.1 Principio de relaciones cruzadas

Las relaciones entre bounded contexts deben respetar L-01 a L-10 (definidas en 1.1). La regla de oro es: **ningún contexto accede directamente a datos de otro; la comunicación es por referencia (ID) o por servicio de aplicación**. En el modelo conceptual, las referencias se representan como relaciones, pero en Fase 2 se traducirán en claves foráneas **solo dentro del mismo esquema**, y en referencias lógicas (sin FK) entre esquemas distintos.

## 3. Propuesta de solución: diagrama global y relaciones cruzadas

### 3.1 Diagrama global de bounded contexts (Mermaid)

```mermaid
flowchart TB
    subgraph CORE["NÚCLEO"]
        IDENTITY["IDENTITY & ACCESS<br/>(tenants, usuarios, roles, permisos)"]
        PARTIES["PARTIES<br/>(pacientes, clientes, aseguradoras,<br/>profesionales, proveedores)"]
        CATALOG["CATALOG<br/>(servicios, productos,<br/>precios, distribución honorarios)"]
        BILLING["BILLING<br/>(factura, NC, ND,<br/>snapshot fiscal, Mock)"]
    end

    subgraph SUPPORT["SOPORTE"]
        FINANCE["FINANCE<br/>(cobros, caja, CxC, CxP,<br/>multimoneda, arqueo)"]
        PAYROLL["PAYROLL<br/>(honorarios generados,<br/>liquidaciones, pagos)"]
        INVENTORY["INVENTORY<br/>(stock, compras,<br/>proveedores, kardex)"]
        REPORTING["REPORTING & AUDIT<br/>(auditoría inmutable,<br/>reportes de solo lectura)"]
    end

    %% Dependencias del núcleo
    BILLING -->|"consume"| PARTIES
    BILLING -->|"consume"| CATALOG
    PARTIES -->|"base de"| IDENTITY
    CATALOG -->|"base de"| IDENTITY

    %% Dependencias de soporte
    PAYROLL -->|"lee factura"| BILLING
    PAYROLL -->|"lee distribución"| CATALOG
    FINANCE -->|"cobra factura"| BILLING
    FINANCE -->|"paga honorario (CxP)"| PAYROLL
    FINANCE -->|"paga proveedor (CxP)"| INVENTORY

    %% Auditoría
    IDENTITY -.->|"eventos"| REPORTING
    PARTIES -.->|"eventos"| REPORTING
    CATALOG -.->|"eventos"| REPORTING
    BILLING -.->|"eventos"| REPORTING
    FINANCE -.->|"eventos"| REPORTING
    PAYROLL -.->|"eventos"| REPORTING
    INVENTORY -.->|"eventos"| REPORTING

    %% Estilos
    classDef core fill:#dbeafe,stroke:#1e40af,stroke-width:2px
    classDef support fill:#fef3c7,stroke:#b45309,stroke-width:2px
    classDef audit fill:#dcfce7,stroke:#15803d,stroke-width:2px

    class IDENTITY,PARTIES,CATALOG,BILLING core
    class FINANCE,PAYROLL,INVENTORY support
    class REPORTING audit
```

**Lectura del diagrama:**

- Las flechas continuas son **dependencias de negocio** (un contexto consume datos de otro).
- Las flechas punteadas son **eventos de auditoría** (todos los contextos emiten eventos a REPORTING & AUDIT).
- El núcleo (azul) no depende de soporte.
- Soporte (amarillo) depende del núcleo.
- Auditoría (verde) no es dependencia de negocio; solo recibe eventos.

### 3.2 Relaciones cruzadas detalladas

| Origen | Destino | Tipo de relación | Cardinalidad | Regla |
|---|---|---|---|---|
| BILLING | PARTIES | Referencia a Cliente Fiscal | N──1 | RN-BI-08 |
| BILLING | CATALOG | Referencia a Servicio/Producto en línea | N──1 | RN-BI-02 |
| BILLING | CATALOG | Referencia a Regla de Distribución | 1──N | RN-BI-03 |
| PAYROLL | BILLING | Referencia a factura emitida | N──1 | RN-PY-01 |
| PAYROLL | CATALOG | Referencia a distribución (solo lectura) | N──1 | RN-PY-02 |
| PAYROLL | PARTIES | Referencia a Profesional | N──1 | RN-PY-01 |
| FINANCE | BILLING | Referencia a factura para cobro | N──M | RN-FI-02 |
| FINANCE | PAYROLL | Referencia a honorario para CxP | N──1 | RN-FI-05, D-55 |
| FINANCE | INVENTORY | Referencia a proveedor para CxP | N──1 | RN-FI-05 |
| FINANCE | PARTIES | Referencia a fuente de cobro (paciente, aseguradora, empresa) | N──1 | RN-FI-04 |
| INVENTORY | PARTIES | Referencia a Proveedor | N──1 | RN-PA-06 |
| INVENTORY | CATALOG | Referencia a Producto | N──1 | RN-IN-01 |
| REPORTING | Todos | Recibe eventos (sin referencia directa) | — | RN-RA-04 |

> **Nota crítica para Fase 2:** las relaciones cruzadas entre esquemas **no serán FK físicas**. Serán referencias lógicas (columnas con el ID, sin constraint de FK) para evitar acoplamiento entre esquemas. Las FK físicas solo existirán dentro del mismo esquema. Esto se documentará en Fase 2.

### 3.3 Validación de límites (L-01 a L-10)

| Regla | Validación | Estado |
|---|---|---|
| **L-01** IDENTITY no depende de nadie | Cumple. IDENTITY es base de PARTIES y CATALOG. | ✅ |
| **L-02** PARTIES no depende de BILLING ni FINANCE | Cumple. PARTIES es catálogo de actores. | ✅ |
| **L-03** CATALOG no depende de BILLING | Cumple. BILLING consume CATALOG, no al revés. | ✅ |
| **L-04** BILLING depende de PARTIES y CATALOG | Cumple. Ver relaciones cruzadas. | ✅ |
| **L-05** PAYROLL depende de BILLING | Cumple. PAYROLL lee factura emitida. | ✅ |
| **L-06** FINANCE depende de BILLING y PAYROLL | Cumple. FINANCE cobra facturas y paga honorarios. | ✅ |
| **L-07** INVENTORY no depende de BILLING ni FINANCE | Cumple. INVENTORY es independiente; FINANCE lee proveedor para CxP, no al revés. | ✅ |
| **L-08** REPORTING depende de todos (solo lectura) | Cumple. Recibe eventos, no modifica. | ✅ |
| **L-09** Ningún módulo accede directamente a tablas de otro | Cumple a nivel conceptual. Se implementará con referencias lógicas en Fase 2. | ✅ |
| **L-10** Auditoría desde cada módulo hacia REPORTING | Cumple. Todos emiten eventos. | ✅ |

**Observación:** hay una **dependencia circular potencial** entre FINANCE y PAYROLL: FINANCE paga honorarios (CxP) y PAYROLL genera la obligación. La resolvemos con D-55: **PAYROLL registra la obligación; FINANCE ejecuta el pago**. La CxP es el puente. No hay ciclo porque PAYROLL no lee de FINANCE; solo escribe la obligación, y FINANCE la lee.

### 3.4 Reglas de negocio consolidadas

> **Total: 34 reglas de negocio** (RN-ID: 5, RN-PA: 6, RN-CA: 6, RN-BI: 8, RN-FI: 8, RN-PY: 6, RN-IN: 5, RN-RA: 5).

#### IDENTITY & ACCESS (5 reglas)
- **RN-ID-01:** Un usuario puede tener múltiples roles en múltiples tenants (D-21).
- **RN-ID-02:** Solo Gerente Corporativo y Super-admin crean/editan roles (D-20).
- **RN-ID-03:** El Admin de Clínica solo asigna roles existentes a usuarios de su clínica.
- **RN-ID-04:** Un permiso pertenece a un módulo; un rol agrupa permisos.
- **RN-ID-05:** Toda asignación de rol queda auditada (usuario, rol, ámbito, tenant, timestamp).

#### PARTIES (6 reglas)
- **RN-PA-01:** Un paciente puede ser su propio cliente fiscal o tener uno distinto.
- **RN-PA-02:** Un cliente fiscal puede ser persona natural o jurídica.
- **RN-PA-03:** Un profesional es independiente y puede estar activo en varias clínicas (D-53).
- **RN-PA-04:** Un profesional pertenece a una o más especialidades.
- **RN-PA-05:** Una aseguradora tiene un baremo asociado (D-37).
- **RN-PA-06:** Un proveedor se vincula a compras en INVENTORY.

#### CATALOG (6 reglas)
- **RN-CA-01:** Todo servicio/producto tiene precio referenciado en USD y se convierte a Bs al facturar (D-24).
- **RN-CA-02:** Todo servicio/producto tiene clasificación fiscal (gravado/exento).
- **RN-CA-03:** Un servicio puede tener cero o más componentes de honorarios.
- **RN-CA-04:** La suma de porcentajes de componentes + porcentaje de clínica = 100%.
- **RN-CA-05:** Un componente puede apuntar a una especialidad o a un profesional específico.
- **RN-CA-06:** El porcentaje de la clínica es el ingreso propio (D-32).

#### BILLING (8 reglas)
- **RN-BI-01:** Un documento emitido es inmutable. Solo se modifica por NC/ND.
- **RN-BI-02:** Toda factura tiene al menos una línea.
- **RN-BI-03:** Las líneas de honorario se separan de las líneas de ingreso propio (D-32).
- **RN-BI-04:** El snapshot fiscal guarda la tasa de cambio aplicada (D-24).
- **RN-BI-05:** La numeración la asigna el Mock/imprenta, no el sistema (D-07).
- **RN-BI-06:** La ND por diferencial cambiario solo se emite con acuerdo registrado (D-43).
- **RN-BI-07:** Todo documento emitido genera un evento de auditoría.
- **RN-BI-08:** Una factura no puede emitirse sin cliente fiscal válido.

#### FINANCE (8 reglas)
- **RN-FI-01:** Todo cobro registra fuente, forma de pago y tasa aplicada (D-24).
- **RN-FI-02:** Un cobro puede cubrir varias facturas; una factura puede recibir varios cobros (D-39).
- **RN-FI-03:** El arqueo se hace por turno y por forma de pago; la supervisora solo registra diferencias (D-41, D-44).
- **RN-FI-04:** Las CxC se separan por fuente (paciente, aseguradora, Cashea, empresa) (D-25).
- **RN-FI-05:** La comisión Cashea es una CxP con destino "Cashea" y se registra como gasto financiero (D-33, D-36).
- **RN-FI-06:** La diferencia cambiaria se registra como value object; solo genera ND si hay acuerdo (D-43).
- **RN-FI-07:** Ningún cobro puede exceder el saldo de la CxC (salvo anticipos, post-MVP, P-05).
- **RN-FI-08:** Toda operación de caja queda auditada (M-12).

#### PAYROLL (6 reglas)
- **RN-PY-01:** Un honorario nace al emitirse la factura, no al cobrarse (D-38).
- **RN-PY-02:** El porcentaje/monto del honorario proviene de la Regla de Distribución de CATALOG (D-51).
- **RN-PY-03:** El pago al profesional se ejecuta generalmente cuando la aseguradora paga (D-38), pero es configurable.
- **RN-PY-04:** Un honorario puede estar pendiente, liquidado o pagado.
- **RN-PY-05:** Los anticipos son post-MVP (P-05).
- **RN-PY-06:** PAYROLL no modifica la factura; solo lee.

#### INVENTORY (5 reglas)
- **RN-IN-01:** Todo movimiento de inventario es trazable (kardex).
- **RN-IN-02:** Las compras se registran; no generan vencimientos ni alertas en MVP (D-45).
- **RN-IN-03:** Se genera alerta cuando stock < stock mínimo. Se **bloquea la venta** cuando stock = 0 (D-59).
- **RN-IN-04:** Los ajustes requieren motivo y quedan auditados.
- **RN-IN-05:** INVENTORY no factura; la venta de un producto genera movimiento de salida, pero la factura vive en BILLING.

#### REPORTING & AUDIT (5 reglas)
- **RN-RA-01:** Todo evento de auditoría es inmutable (D-57).
- **RN-RA-02:** Los reportes son de solo lectura; no modifican datos.
- **RN-RA-03:** Toda ejecución de reporte sensible queda registrada.
- **RN-RA-04:** REPORTING & AUDIT no depende de ningún módulo de negocio; recibe eventos.
- **RN-RA-05:** El Gerente Corporativo tiene acceso total a reportes de todas las clínicas (D-15).

### 3.5 Decisiones pendientes para Fase 2

| ID | Decisión pendiente | Contexto |
|---|---|---|
| P2-01 | Traducción de bounded contexts a esquemas PostgreSQL (`identity.*`, `billing.*`, etc.) | D-49 |
| P2-02 | Configuración de `search_path` y modelos Eloquent por esquema | D-49 |
| P2-03 | Diseño de RLS por esquema y por tenant | R-13 |
| P2-04 | Referencias lógicas entre esquemas (sin FK física) | L-09 |
| P2-05 | Tipos de datos para montos (decimal vs. entero en centavos) | D-24 |
| P2-06 | Snapshot fiscal: qué campos exactos guardar | F-06 |
| P2-07 | Numeración fiscal: cómo simularla en el Mock | F-05, D-07 |
| P2-08 | Índices compuestos por tenant | R-13 |
| P2-09 | Estrategia de inmutabilidad de documentos emitidos | RN-BI-01 |
| P2-10 | Diseño de tablas de auditoría (particionamiento por fecha) | RN-RA-01 |

## 4. Justificación de decisiones

- **Diagrama Mermaid:** versionable, editable, se renderiza en GitHub/GitLab. Es el estándar para documentación técnica.
- **Referencias lógicas entre esquemas (no FK):** evita acoplamiento entre bounded contexts y respeta L-09. Las FK físicas solo dentro del mismo esquema.
- **CxP como puente FINANCE-PAYROLL:** resuelve la dependencia circular potencial. PAYROLL escribe la obligación; FINANCE la lee y ejecuta el pago.
- **34 reglas de negocio consolidadas:** son la base del motor de reglas en Fase 3 y de las validaciones en Fase 6.

## 5. Riesgos y consideraciones

| ID | Riesgo | Impacto | Mitigación |
|---|---|---|---|
| R-52 | Referencias lógicas sin FK → integridad referencial débil | Medio | Validación en aplicación + auditoría |
| R-53 | Dependencia circular FINANCE-PAYROLL mal resuelta | Medio | D-55: CxP como puente |
| R-54 | 34 reglas de negocio sin motor centralizado → dispersión | Medio | Centralizar en Fase 3 |
| R-55 | Diagrama Mermaid no se renderiza en el visor del usuario | Bajo | Verificar visor; alternativa ASCII disponible |

## 6. Alternativas disponibles

- **Alternativa A (recomendada):** referencias lógicas entre esquemas, CxP como puente, reglas consolidadas.
- **Alternativa B:** FK físicas entre esquemas. Acopla contextos, viola L-09. Descartada.
- **Alternativa C:** Fusionar FINANCE y PAYROLL. Acopla tesorería con nómina. Descartada.

## 7. Entregables de esta sub-fase

- ✅ Diagrama global Mermaid de bounded contexts.
- ✅ Relaciones cruzadas detalladas (13 relaciones).
- ✅ Validación de límites L-01 a L-10.
- ✅ 34 reglas de negocio consolidadas.
- ✅ 10 decisiones pendientes para Fase 2.
- ✅ Cierre formal de Fase 1.

## 8. Criterios de aceptación de 1.3

- [ ] Confirmas el diagrama global y las relaciones cruzadas.
- [ ] Confirmas la validación de límites L-01 a L-10.
- [ ] Confirmas las 34 reglas de negocio.
- [ ] Confirmas las 10 decisiones pendientes para Fase 2.
- [ ] Confirmas el cierre de Fase 1.

## 9. Preguntas pendientes

- **1.3-P1:** ¿Confirmas el diagrama global y las relaciones cruzadas?
- **1.3-P2:** ¿Confirmas la validación de límites (sin ciclos, sin violaciones)?
- **1.3-P3:** ¿Confirmas las 34 reglas de negocio o quieres ajustar alguna?
- **1.3-P4:** ¿Confirmas las 10 decisiones pendientes para Fase 2?
- **1.3-P5:** ¿Quieres que en Fase 2 empiece por el **diseño de los esquemas PostgreSQL** (P2-01 a P2-04) o por el **motor fiscal** (P2-05 a P2-10)?

## 10. Estado de aprobación

- **Fase 0:** CERRADA ✅
- **Sub-fase 1.1:** CERRADA ✅
- **Sub-fase 1.2-A:** CERRADA ✅
- **Sub-fase 1.2-B:** CERRADA ✅
- **Sub-fase 1.3:** entregada, **pendiente de tu validación**.
- **Fase 1:** **pendiente de cierre formal** tras tu validación de 1.3.
- **No avanzo a Fase 2** hasta que confirmes los criterios de aceptación y respondas 1.3-P1 a 1.3-P5.
- **Recordatorio:** sigo sin escribir código ni diseñar tablas. Esto es el mapa conceptual definitivo.

---

**Resumen:** la Fase 1 cierra con 8 bounded contexts, 59 decisiones (D-01 a D-59), 34 reglas de negocio, 10 límites validados, 13 relaciones cruzadas y 10 decisiones pendientes para Fase 2. El diagrama Mermaid te queda como documentación versionable del modelo de dominio.

¿Validamos 1.3 y cerramos Fase 1?