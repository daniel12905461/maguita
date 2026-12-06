import 'package:flutter/material.dart';

import '../state/app_state.dart';

class BottomNav extends StatelessWidget {
  const BottomNav({super.key, required this.estado});

  final AppState estado;

  @override
  Widget build(BuildContext context) {
    return NavigationBar(
      selectedIndex: estado.indicePestana,
      onDestinationSelected: (indice) {
        if (indice == 0) {
          estado.irACatalogo();
        } else {
          estado.irACarrito();
        }
      },
      destinations: [
        const NavigationDestination(
          icon: Icon(Icons.grid_view_outlined),
          selectedIcon: Icon(Icons.grid_view),
          label: 'Catálogo',
        ),
        NavigationDestination(
          icon: Badge(
            isLabelVisible: estado.totalItems > 0,
            label: Text('${estado.totalItems}'),
            child: const Icon(Icons.shopping_cart_outlined),
          ),
          selectedIcon: Badge(
            isLabelVisible: estado.totalItems > 0,
            label: Text('${estado.totalItems}'),
            child: const Icon(Icons.shopping_cart),
          ),
          label: 'Carrito',
        ),
      ],
    );
  }
}
