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
            child: Stack(
              children: [
                Container(
                  height: 88,
                  width: double.infinity,
                  color: theme.colorScheme.surfaceContainerHighest,
                  child: ImagenProducto(producto: producto),
                ),
                Positioned(
                  top: 8,
                  right: 8,
                  child: Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                    decoration: BoxDecoration(
                      color: producto.agotado
                          ? theme.colorScheme.error
                          : theme.colorScheme.primary,
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: Text(
                      producto.estadoTexto,
                      style: const TextStyle(
                        fontSize: 11,
                        color: Colors.white,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                ),
                Positioned(
                  left: 8,
                  right: 8,
                  bottom: 8,
                  child: Text(
                    producto.nombre,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontWeight: FontWeight.w700,
                      color: Colors.white,
                      shadows: [Shadow(blurRadius: 6, color: Colors.black87)],
                    ),
                  ),
                ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(10, 8, 10, 10),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Align(
                        alignment: Alignment.centerLeft,
                        child: UnitChip(
                          unidad: unidad,
                          unidades: producto.unidades,
                          onCambiar: (nueva) =>
                              estado.cambiarUnidadTarjeta(producto, nueva),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    if (producto.agotado)
                      Text(
                        'Agotado',
                        style: TextStyle(color: theme.colorScheme.error),
                      )
                    else if (cantidad == 0)
                      InkWell(
                        onTap: () =>
                            estado.cambiarCantidadTarjeta(producto, unidad, 1),
                        child: CircleAvatar(
                          radius: 14,
                          backgroundColor: theme.colorScheme.primaryContainer,
                          child: Icon(
                            Icons.add,
                            size: 16,
                            color: theme.colorScheme.onPrimaryContainer,
                          ),
                        ),
                      )
                    else
                      QuantityStepper(
                        cantidad: cantidad,
                        compacto: true,
                        onCambiar: (delta) => estado.cambiarCantidadTarjeta(
                          producto,
                          unidad,
                          delta,
                        ),
                      ),
                  ],
                ),
                if (!producto.agotado) ...[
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
