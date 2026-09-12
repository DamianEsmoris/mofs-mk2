# MOFS Mk.2 (WIP)

*My Own Financial System Mk.2*

Continuación directa de una planilla de calculo.
Si una apestosa pero funcional planilla de calculo.

---

# MOFS Mk.1

## Motivacion

Soy bastante malo con tener noción de la plata, mi único trigger de estado financiero era que si mediados de mes me quedaba menos de la mitad del sueldo **podía** ser malo.

Esto además de ser bastante vago era difícil de considerar en los casos cuando:

- **Ahorros regulares**: cuando comencé a ahorrar regularmente al inicio del mes cada vez debía considerar los fondos de la tarjeta ya depositados en la cuenta de ahorro.
- **Gastos espontáneos**: regalos, cumpleaños o cualquier gasto fuera de lo común rompen la simetría del mes.
- **El estado de cuenta**: depender de una aplicación que puede tener downtimes me frustra!.

## Baby steps

**El incidente**

Un día cualquiera a dos semanas de volver a cobrar estaba "corto de plata", debía controlar muy bien cuanto gastaba y para encontrar calma sobre eso se me ocurrió prorratear la plata en las semanas que faltaban.

$$GastoSemana \leq MontoInicial/SemanasRestantes$$ iba a poder pasar la semana al menos igual de bien que la anterior.

Estuve un tiempo realizando esta práctica hasta que vi tanto potencial en ella que se me ocurrió llevara a un Excel, pero no cualquier Excel. Uno ideado a medida para mi sistema, el cual llevo 9 meses usando de forma religiosa.

## Excel

1. **Idea del prorrateo:** como venía con este concepto semanal decidí llevarlo al Excel de una. Para ello debía dividir mis ingresos en 4 semanas aunque...

No todos los meses tienen 4 semanas de 7 días, *de hecho solo Febrero es el caso si el año no es bisiesto y comienza un Lunes*).

2. **Refinado del prorrateo**: al toparme con esta barrera estuve analizando las posibles formas de solucionar el inconveniente hasta llegar a la idea del prorrateo diario.

Pese a ser algo en lo cual no estaba muy convencido al principio ya que no quería controlar los gastos día a día sino que prefería hacerlo a nivel semanal. Para solucionar esto concluí con generar semanas del Lunes a Domingo (o del 1er día del mes al 1er Domingo del mes en su defecto) y que el budget semanal sea la suma de los días de esa semana.

3. **Inicio de semana**: este sistema parecía ideal aunque me encontré otra problemática. La primera semana del mes (en mi caso) tiene la particularidad de que es en la que hago el surtido de víveres y pago todo el mes de transporte.

Esto terminaba desbalanceando el resto de las semanas, dado que me comía la cuota semanal en solo pagar estas dos cosas. Esto era subsanable si las semanas terminaban arrastrando el saldo de la semana anterior, cosa la cual me pareció razonable de implementar, castigar el exceso y considerar los saldos positivos.

4. **Variables**: con toda la idea pronta se me ocurrió generar una tabla de variables en donde pudiera referenciar mis ingresos para realizar las cuentas y anoté un aproximado gastos iniciales que tenía (surtido y transporte). Con estos últimos dos se me vino a la cabeza otro concepto más...

5. **Boost semanal**: si al empezar el mes gasto más ¿por qué no considerarlo al momento de realizar las cuentas?, y ahí surgió una de las ideas que más me simplificó la operativa de este Excel.

El concepto era simple sumar el aproximado de gastos iniciales y descontarlos de los ingresos, de esta forma ya estaban considerados.

Y como ya sabía que mi primera semana podía durar un tiempo volátil decidí recurrir a lo práctico: si pago las cosas a principio de mes, ¿por qué no hacer que el principio de mes sean los días 1-7 sin importar cuales sean? Al fin y al cabo es una semana aunque sea vista desde otro ángulo.

*Este boost se prorratea sobre los primeros 7 días como adicional al monto ya asignado.*

6. **Implementación**: mencioné la tabla de variables y la lógica para dividir los ingresos pero no como se cargan los gastos. Bueno el sistema es bastante amigable, armé un calendario dinámico según el mes donde cada fila es un día del mes y las celdas son los registros.

Pudiendo indicar varios gastos en un día, los cuales son considerados en la semana correspondiente.
Esto más un resumen de totales fue todo lo que me bastó para empezar a usar este sistema.

7. **Ahorros**: el primer mes no estaba considerando los ahorros dado que tenía un gasto grande la segunda quincena del mes, iba a pagar un pasaje para mis primeras vacaciones del otro lado del charco.

El problema fue ¿cómo buscarle un espacio a este gasto? Dado que la suma del mismo me comía todo el dinero destinado a esa semana. Podía arrastrar la deuda semana a semana pero esto me dejaba con una muy mala noción de cuanto podía gastar sin hacer cuentas. Hasta que eventualmente me di cuenta que esto se arregla con mi cosa favorita en el mundo, **más prorrateo**. Si sabía cuanto iba a gastar podía registrar el pagos en cuotas cada semana, y eso hice. De esta forma terminé ideando la estrategia que utilizo para registrar ahorros. 

**Aquí nacieron los benditos pagos virtuales**; un pilar de mi economía.

## > Y si era tan listo, ¿por qué se murió?

Como ya mencioné llevo 9 meses con este sistema en práctica y me siento muy cómodo con el mismo, no siento fricción y se volvió parte de mi rutina completamente

Puedo ver los números rápidamente y saber en que situación me encuentro. Hay casos en donde puedo planificar a futuro! pero creo que es momento de dar un salto, de hacer algo más grande, que solucione los siguientes aspectos:

1. **Ahorros**: aunque el sistema de ahorros sea funcional y bastante maleable en como organizar los pagos virtuales, en realidad es un **hack que ideé sobre la marcha** y es bastante tedioso de llevar a cabo, dado que el prorrateo debe ser registrado com gastos individuales *lo cual podría tener sus pros pero en realidad no es más que una molestia*. 

2. **Falta de etiquetado**: cuando registro los pagos dentro de la grilla los anoto como `200;Café` y me permite tener una referencia del gasto pero no te permite consultar totales por tipo de gasto.

3. **Ahorros invisibles**: una nueva necesidad que creció junto al sistema es la gestión de ahorros, generalmente guardo un monto `x` dividido en pagos virtuales en una cuenta de ahorros, hago lo mismo con los cierres positivos de mes *generalmente...*.

Aunque en mi cuenta de ahorros esto lo veo como un monto fijo sin desarrollo, sin poder consultar a que se debe cada saldo, ni tampoco contabilizo los consumos.

4. **Gastos invisibles**: una forma de abordar los gastos espontáneos cuando superan cierto monto es: cubrirlos con los ahorros y tenerlos en cuenta para compensarlos el siguiente mes. Aunque como es de imaginar esto no es nada riguroso ni ofrece mucho detalle, y mucho menos planificación, *es todo un proceso artesanal...*
