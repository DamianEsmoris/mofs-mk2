# MOFS Mk.2 (WIP)

*My Own Financial System Mk.2*

Más que una continuación es una reformulación a partir del experimento de campo que resulto de Mk.1.

Después de su análisis, estos son los pilares del nuevo core del sistema:
* **Movimiento**: evento con fecha en al cual se mueve cierto monto de una cuenta `a` a `b` con una estrategia determinada.
* **Cuenta**: origen o destino de un movimiento (P.Ej.: Fondo de emergencia, corriente, entrada y salida).
* **Estrategia**: forma en la cual se distribuye el monto sobre el tiempo:
    * One-shot: movimiento efectuado el mismo día.
    * Prorateo: movimiento dividido en todos los días del mes.
    * Prorateo dinámico: similar al prorrateo con la diferencia de tener fecha de inicio, la cual es compartida con el movimiento.

Adicionalmente para simplificar la operativa y no tener que reconfigurar un mismo movimiento si este se repetía con cierta frecuencia consideré los **templates** (planificación de movimientos con posible recurrencia)
además de un sistema de categorización simple con `tags` para etiquetar movimientos y/o templates.

## Tecnología

Partiendo con la misma tónica, el enfoque fue en la prácticidad de usar desde el teléfono.

La planilla de Sheets pese a ser agradable en el estado actual, mis conocimientos de planillas de cálculo no son los suficientes como para que escale con la correcta usabilidad.
+ Quería tener la posibilidad de analizar mis datos sobre el tiempo ¿Y que mejor que una **base de datos relacional** para eso? En donde toda la información se puede obtener a golpe de consulta.

Teniendo claro que se venía un cambio de stack, lo cual iba a ameritar un programa capaz de presentar y escribir en la base de datos. Solamente quedaba ver que tecnología usar.

Al ser un proyecto personal y monousuario (lo cual simplificaba bastante las cosas). Decidí cortar toda la complejidad de armar una API HTTP para experimentar armando un monolito **PHP** (cosa que hasta ahora nunca hice), y que mejor que acompañarlo con **SQLITE** para estar en la cúspide de la simplicidad.

*Barajé la idea de incursionar en hacer una aplicación nativa para Android. Aunque 3 doritos después me di cuenta que es algo muy ambicioso y hubiera matado el proyecto.*

*Edit: llevo meses trancado tan solo con la fundamentación...*

### Base de datos

Como mencioné anteriormente voy a usar una base de datos relacional la cual va estar documentada en `migrations/` aunque no creo que sea algo muy grande a nivel de estructura las tablas van a ser:

| Tabla                      | Descripción                                                                                                                             |
|----------------------------|-----------------------------------------------------------------------------------------------------------------------------------------|
| `account`                  | Origen y destino de los movimientos                                                                                                     |
| `movement`                 | Movimiento en particular                                                                                                                 |
| `template`                 | Template con el cual se generan movimientos                                                                                             |
| `tag`                      | Etiquetado de movimientos para identificar ciertos gastos como: suscripciones, cenas, etc.                                              |
| `movement_tag`             | Relación N:M entre los movimientos y tags                                                                                               |
| `template_tag`             | Relación N:M entre templates y tags para que el movimiento resultante ya tenga cargado los tags                                         |
| `template_trigger_history` | Guardado histórico de ejecución (esto se ideó para evitar que se reejecute un trigger dos veces si la primera fue ejecución fue manual) | 

## App

No tengo mucho para explayarme al respecto para darle color (al menos por ahora)

Apunto a una PWA basicona en PHP con la menor cantidad de dependencias posible. Veremos como evoluciona esto...

---

# MOFS Mk.1

Esta es una planilla en la cual tenía una tabla de carga por cada mes, con un resumen de los totales de las semanas.

## Motivacion

Soy bastante malo con tener noción noción de la plata, mi único trigger de estado financiero era que si mediados de mes me quedaba menos de la mitad del sueldo **podía** ser malo.

Esto además de ser bastante vago era difícil de considerar los casos cuando:

- **Ahorros regulares**: cuando comencé a ahorrar regularmente al inicio del mes cada vez debía considerar los fondos de la tarjeta ya depositados en la cuenta de ahorro.
- **Gastos espontáneos**: regalos, cumpleaños o cualquier gasto fuera de lo común rompe la simetría del mes.
- **El estado de cuenta**: depender de una aplicación que puede que puede tener downtimes me frustra!

## Baby steps

**El incidente**

Un día cualquiera a dos semanas de volver a cobrar estaba "corto de plata", debía controlar muy bien cuanto gastaba y para encontrar calma sobre eso se me ocurrió prorratear la plata en las semanas que faltaban.

$$GastoSemana \leq MontoInicial/SemanasRestantes$$ iba a poder pasar la semana al menos igual de bien que la anterior.

Estuve un tiempo realizando esta práctica hasta que vi tanto potencial en ella que se me ocurrió llevara a un Excel, pero no cualquier Excel. Uno ideado a medida para mi sistema el cual llevo 9 meses usando de forma religiosa.

## Excel

1. **Idea del prorrateo:** como venía con este concepto semanal decidí llevarlo al Excel de una. Para ello debía dividir mis ingresos en 4 semanas aunque...

No todos los meses tienen 4 semanas de 7 días *de hecho solo Febrero es el caso si el año no es bisiesto y comienza un Lunes*.

2. **Refinado del prorrateo**: al toparme con esta barrera estuve analizando las posibles formas de solucionar el inconveniente hasta llegar a la idea del prorrateo diario.

Pese a ser algo en lo cual no estaba muy convencido al principio ya que no quería controlar los gastos día a día sino que prefería hacerlo a nivel semanal. Para solucionar esto concluí con generar semanas del Lunes a Domingo (o del 1er día del mes al 1er Domingo del mes en su defecto) y que el budget semanal sea la suma de los días de esa semana.

3. **Inicio de semana**: este sistema parecía ideal aunque me encontré otra problemática. La primera semana del mes (en mi caso) tiene la particularidad de que es en la que hago el surtido de víveres y pago todo el mes de transporte.

Esto terminaba desbalanceando el resto de las semanas, dado que me comía la cuota semanal en solo pagar estas dos cosas. Esto era subsanable si las semanas terminaban arrastrando el saldo de la semana anterior, cosa la cual me pareció razonable de implementar, castigar el exceso y considerar los saldos positivos.

4. **Variables**: con toda la idea pronta se me ocurrió generar una tabla de variables en donde pudiera referenciar mis ingresos para realizar las cuentas y anoté un aproximado gatos iniciales que tenía (surtido y transporte). Con estos últimos dos se me vino a la cabeza otro concepto más...

5. **Boost semanal**: si al empezar el mes gasto más ¿por qué no considerarlo al momento de realizar las cuentas?, y ahí surgió una de las que más me simplificó la operativa de este Excel.

La idea era simple sumar el aproximado de gastos iniciales y descontarlos de los ingresos, de esta forma ya estaban considerados. Y como ya sabía que mi primera semana podía durar un tiempo volátil decidí ir a la idea más simple. Como pago las cosas a principio de mes ¿por qué no hacer que el principio de mes sean 7 días? Al fin y al cabo es una semana aunque sea vista desde otro ángulo y ahí me decidí.

*Este boost se iba a prorratear sobre 7 días y se iba a sumar al monto ya asignado al los días mencionados.*

6. **Implementación**: mencioné la tabla de variables y la lógica para dividir los ingressos pero no como se cargan los gastos. Bueno el sistema amigable, armé un calendario dinámico según el mes donde cada fila es un día del mes y las celdas son los registros.

Pudiendo indicar varios gastos en un día los cuales son considerados en la semana correspondiente.
Esto más un resumen de totales fue todo lo que me bastó para empezar a usar este sistema.

7. **Ahorros**: el primer mes no estaba considerando los ahorros dado que tenía un gasto grande la segunda quincena del mes, iba a pagar un pasaje para mis primeras vacaciones del otro lado del charco.

El problema fue ¿cómo buscarle un espacio a este gasto? Dado que la suma del mismo me comía todo el dinero destinado a esa semana. Podía arrastrar la deuda semana a semana pero esto me dejaba con una muy mala noción de cuanto podía gastar sin hacer cuentas. Hasta que eventualmente me di cuenta que esto se arregla con mi cosa favorita, **más prorrateo**. Si sabía cuanto iba a gastar las podía registrar el pago en cuotas cada semana, y eso hice. De esta forma terminé ideando la forma que utilizo para registrar ahorros. 

**Aquí nacieron los benditos pagos virtuales** un pilar de mi economía.


## > Y si era tan listo, ¿por qué se murió?

Como ya mencioné llevo 9 meses con este sistema en práctica y me siento muy cómodo con el mismo, no siento fricción y se volvió mi rutina completa.

Puedo ver los números rápidamente y saber que situación me encuentro. Hay en casos en donde puedo planificar a futuro! pero creo que es momento de dar un salto, de hacer algo más grande que solucione los siguientes aspectos:

1. **Ahorros**: aunque el sistema de ahorros sea funcional y bastante maleable en como organizar los pagos virtuales, en realidad es un **hack que idee sobre la marcha** y es bastante tedioso de llevar a cabo dado que el prorrateo debe ser manual *lo cual podría tener sus pros en realidad no es más que una molestia*. 

2. **Falta de etiquetado**: cuando registro los pagos dentro de la grilla los anoto como `200;Café` y me permite tener una referencia del gasto pero no te permite consultar totales por tipo de gasto.

3. **Ahorros invisibles**: una nueva necesidad que creció junto al sistema es la gestión de ahorros, generalmente guardo una cantidad que divido pagos virtuales en una cuenta de ahorros, hago lo mismo con los cierres positivos de mes *generalmente...*.

Aunque en mi cuenta de ahorros esto lo veo como un monto fijo sin desarrollo, sin poder consultar a que se debe cada saldo ni tampoco contabilizo cuando los consumos.

4. **Gastos invisibles**: una forma de abordar los gastos espontáneos cuando superan cierto monto es cubrirlos con los ahorros y tenerlos en cuenta para compensar el siguiente mes aunque sin mucha rigurosidad ni detalle.
