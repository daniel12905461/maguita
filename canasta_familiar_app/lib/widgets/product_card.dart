import 'package:flutter/material.dart';

import '../models/producto.dart';
import '../state/app_state.dart';
import 'imagen_producto.dart';
import 'quantity_stepper.dart';
import 'unit_chip.dart';

class ProductCard extends StatelessWidget {
  const ProductCard({
    super.key,
    required this.estado,
    required this.producto,
    required this.onAbrirDetalle,
  });

  final AppState estado;
  final Producto producto;
  final VoidCallback onAbrirDetalle;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final unidad = estado.unidadDeTarjeta(producto);
    final cantidad = estado.cantidadDeTarjeta(producto, unidad);

    return Card(
      clipBehavior: Clip.antiAlias,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          InkWell(
            onTap: onAbrirDetalle,
            child: Container(
              height: 88,
              color: theme.colorScheme.surfaceContainerHighest,
              child: ImagenProducto(producto: producto),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(10, 8, 10, 10),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                InkWell(
                  onTap: onAbrirDetalle,
                  child: Text(
                    producto.nombre,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontWeight: FontWeight.w700),
                  ),
                ),
                const SizedBox(height: 3),
                Text(
                  producto.estadoTexto,
                  style: TextStyle(
                    fontSize: 12,
                    color: producto.agotado
                        ? theme.colorScheme.error
                        : theme.colorScheme.primary,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 8),
                Row(
                  children: [
                    UnitChip(
                      unidad: unidad,
                      unidades: producto.unidades,
                      onCambiar: (nueva) =>
                          estado.cambiarUnidadTarjeta(producto, nueva),
                    ),
                    const SizedBox(width: 6),
                    Text(
                      'Bs ${unidad.precio}',
                      style: const TextStyle(fontWeight: FontWeight.w700),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                if (producto.agotado)
                  SizedBox(
                    width: double.infinity,
                    child: OutlinedButton(
                      onPressed: null,
                      child: Text('Agotado'),
                    ),
                  )
                else ...[
                  if (cantidad == 0)
                    Align(
                      alignment: Alignment.centerLeft,
                      child: InkWell(
                        onTap: () =>
                            estado.cambiarCantidadTarjeta(producto, unidad, 1),
                        child: CircleAvatar(
                          backgroundColor: theme.colorScheme.primaryContainer,
                          child: Icon(
                            Icons.add,
                            color: theme.colorScheme.onPrimaryContainer,
                          ),
                        ),
                      ),
                    )
                  else
                    Align(
                      alignment: Alignment.centerLeft,
                      child: QuantityStepper(
                        cantidad: cantidad,
                        compacto: true,
                        onCambiar: (delta) => estado.cambiarCantidadTarjeta(
                          producto,
                          unidad,
                          delta,
                        ),
                      ),
                    ),
                  const SizedBox(height: 8),
                  SizedBox(
                    width: double.infinity,
                    child: FilledButton.icon(
                      onPressed: () =>
                          estado.agregarTarjetaAlCarrito(producto, unidad),
                      icon: const Icon(Icons.add_shopping_cart, size: 16),
                      label: const Text('Carrito'),
                      style: FilledButton.styleFrom(
                        padding: const EdgeInsets.symmetric(vertical: 8),
                      ),
                    ),
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }
}
