import 'package:flutter/material.dart';

import '../state/app_state.dart';
import '../widgets/imagen_producto.dart';
import '../widgets/quantity_stepper.dart';
import '../widgets/unit_chip.dart';

class DetalleProductoView extends StatelessWidget {
  const DetalleProductoView({super.key, required this.estado});

  final AppState estado;

  @override
  Widget build(BuildContext context) {
    final producto = estado.detalleProducto;
    final unidad = estado.detalleUnidad;
    if (producto == null || unidad == null) {
      return const Center(child: Text('Producto no disponible.'));
    }

    final theme = Theme.of(context);
    final subtotal = unidad.precioNum * estado.detalleCantidad;

    return SingleChildScrollView(
      padding: const EdgeInsets.fromLTRB(20, 12, 20, 24),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              IconButton(
                icon: const Icon(Icons.arrow_back),
                onPressed: estado.cerrarDetalle,
              ),
              const Text(
                'Detalle',
                style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Container(
            height: 210,
            decoration: BoxDecoration(
              color: theme.colorScheme.surfaceContainerHighest,
              borderRadius: BorderRadius.circular(20),
            ),
            clipBehavior: Clip.antiAlias,
            child: ImagenProducto(producto: producto, iconSize: 72),
          ),
          const SizedBox(height: 20),
          Text(
            producto.nombre,
            style: theme.textTheme.headlineSmall?.copyWith(
              fontWeight: FontWeight.bold,
            ),
          ),
          const SizedBox(height: 6),
          Text(
            producto.estadoTexto,
            style: TextStyle(
              color: producto.agotado
                  ? theme.colorScheme.error
                  : theme.colorScheme.primary,
              fontWeight: FontWeight.w600,
            ),
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              UnitChip(
                unidad: unidad,
                unidades: producto.unidades,
                onCambiar: estado.cambiarUnidadDetalle,
              ),
              const SizedBox(width: 8),
              Text(
                'Bs ${unidad.precio}',
                style: const TextStyle(fontWeight: FontWeight.w700),
              ),
            ],
          ),
          const SizedBox(height: 24),
          if (producto.agotado)
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text('Cantidad'),
                Text(
                  'Agotado',
                  style: TextStyle(color: theme.colorScheme.error),
                ),
              ],
            )
          else
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text('Cantidad'),
                QuantityStepper(
                  cantidad: estado.detalleCantidad,
                  onCambiar: estado.cambiarCantidadDetalle,
                ),
              ],
            ),
          const SizedBox(height: 12),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text('Subtotal'),
              Text(
                'Bs ${subtotal.toStringAsFixed(2)}',
                style: const TextStyle(fontWeight: FontWeight.bold),
              ),
            ],
          ),
          const SizedBox(height: 28),
          FilledButton(
            onPressed: producto.agotado ? null : estado.comprarAhora,
            child: const Text('Comprar'),
          ),
          const SizedBox(height: 10),
          OutlinedButton(
            onPressed: producto.agotado ? null : estado.agregarDetalleAlCarrito,
            child: const Text('Agregar al carrito'),
          ),
        ],
      ),
    );
  }
}
