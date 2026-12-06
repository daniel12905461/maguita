import 'package:flutter/material.dart';

import '../state/app_state.dart';
import '../widgets/imagen_producto.dart';
import '../widgets/quantity_stepper.dart';
import '../widgets/unit_chip.dart';
import 'checkout_view.dart';

class CarritoTab extends StatefulWidget {
  const CarritoTab({super.key, required this.estado});

  final AppState estado;

  @override
  State<CarritoTab> createState() => _CarritoTabState();
}

class _CarritoTabState extends State<CarritoTab>
    with AutomaticKeepAliveClientMixin {
  @override
  bool get wantKeepAlive => true;

  @override
  Widget build(BuildContext context) {
    super.build(context);
    return AnimatedSwitcher(
      duration: const Duration(milliseconds: 180),
      child: widget.estado.enCheckout
          ? CheckoutView(key: const ValueKey('checkout'), estado: widget.estado)
          : CarritoView(key: const ValueKey('carrito'), estado: widget.estado),
    );
  }
}

class CarritoView extends StatelessWidget {
  const CarritoView({super.key, required this.estado});

  final AppState estado;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final items = estado.carrito;

    if (items.isEmpty) {
      return Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(
              Icons.shopping_cart_outlined,
              size: 56,
              color: theme.colorScheme.outline,
            ),
            const SizedBox(height: 12),
            const Text('Tu carrito está vacío.'),
            const SizedBox(height: 8),
            FilledButton(
              onPressed: estado.irACatalogo,
              child: const Text('Ir al catálogo'),
            ),
          ],
        ),
      );
    }

    return Column(
      children: [
        if (estado.error != null)
          MaterialBanner(
            content: Text(estado.error!),
            leading: const Icon(Icons.info_outline),
            actions: [
              TextButton(
                onPressed: estado.limpiarError,
                child: const Text('Entendido'),
              ),
            ],
          ),
        Expanded(
          child: ListView.separated(
            padding: const EdgeInsets.fromLTRB(12, 12, 12, 8),
            itemCount: items.length,
            separatorBuilder: (_, _) => const SizedBox(height: 10),
            itemBuilder: (context, indice) {
              final item = items[indice];
              return Card(
                child: Padding(
                  padding: const EdgeInsets.all(10),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      ClipRRect(
                        borderRadius: BorderRadius.circular(10),
                        child: SizedBox(
                          width: 62,
                          height: 62,
                          child: ImagenProducto(
                            producto: item.producto,
                            iconSize: 28,
                          ),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Expanded(
                                  child: Text(
                                    item.producto.nombre,
                                    style: const TextStyle(
                                      fontWeight: FontWeight.w700,
                                    ),
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                ),
                                IconButton(
                                  icon: const Icon(Icons.delete_outline),
                                  color: theme.colorScheme.error,
                                  onPressed: () => estado.eliminarItem(item),
                                ),
                              ],
                            ),
                            const SizedBox(height: 4),
                            Row(
                              children: [
                                const Text('Unidad: '),
                                UnitChip(
                                  unidad: item.unidad,
                                  unidades: item.producto.unidades,
                                  onCambiar: (unidad) =>
                                      estado.cambiarUnidadItem(item, unidad),
                                ),
                              ],
                            ),
                            const SizedBox(height: 8),
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                QuantityStepper(
                                  cantidad: item.cantidad,
                                  compacto: true,
                                  onCambiar: (delta) =>
                                      estado.cambiarCantidadItem(item, delta),
                                ),
                                Text(
                                  'Bs ${item.subtotal.toStringAsFixed(2)}',
                                  style: const TextStyle(
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              );
            },
          ),
        ),
        Container(
          padding: const EdgeInsets.fromLTRB(20, 12, 20, 16),
          decoration: BoxDecoration(
            color: theme.colorScheme.surface,
            border: Border(
              top: BorderSide(color: theme.colorScheme.outlineVariant),
            ),
          ),
          child: Column(
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Text(
                    'Total',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
                  ),
                  Text(
                    'Bs ${estado.totalCarrito.toStringAsFixed(2)}',
                    style: const TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              SizedBox(
                width: double.infinity,
                child: FilledButton(
                  onPressed: estado.irACheckout,
                  child: const Text('Continuar'),
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}
