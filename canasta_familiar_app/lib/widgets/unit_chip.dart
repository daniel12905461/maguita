import 'package:flutter/material.dart';

import '../models/unidad_venta.dart';

class UnitChip extends StatelessWidget {
  const UnitChip({
    super.key,
    required this.unidad,
    required this.unidades,
    required this.onCambiar,
  });

  final UnidadVenta unidad;
  final List<UnidadVenta> unidades;
  final ValueChanged<UnidadVenta> onCambiar;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return PopupMenuButton<UnidadVenta>(
      padding: EdgeInsets.zero,
      constraints: const BoxConstraints(minWidth: 120),
      onSelected: onCambiar,
      itemBuilder: (context) => unidades
          .map(
            (opcion) => PopupMenuItem<UnidadVenta>(
              value: opcion,
              child: Text('${opcion.etiqueta}  Bs ${opcion.precio}'),
            ),
          )
          .toList(),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
        decoration: BoxDecoration(
          color: theme.colorScheme.primaryContainer,
          borderRadius: BorderRadius.circular(999),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              '${unidad.etiqueta}  Bs ${unidad.precio}',
              style: TextStyle(
                color: theme.colorScheme.onPrimaryContainer,
                fontWeight: FontWeight.w600,
              ),
            ),
            Icon(
              Icons.arrow_drop_down,
              size: 18,
              color: theme.colorScheme.onPrimaryContainer,
            ),
          ],
        ),
      ),
    );
  }
}
