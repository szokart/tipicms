# Panel Administracyjny Modułów TIPIcms

## 📁 Struktura plików

```
tipiadmin/panel/strukture/general/modules/
├── modules.php              # Główny kontroler modułów
├── index.php               # Lista modułów (widok główny)
├── info.php                # Szczegółowe informacje o module
├── install_menu.php        # Skrypt instalacji pozycji menu
├── menu.sql               # Zapytanie SQL do dodania menu
├── README.md              # Ta dokumentacja
└── plus/
    ├── head.php           # Zasoby CSS
    └── footer.php         # Zasoby JS
```

## 🚀 Instalacja panelu modułów

### Krok 1: Dodanie pozycji menu
Wykonaj jedno z poniższych działań:

**Opcja A - Zapytanie SQL:**
```sql
INSERT INTO typ (name, menu, icon, view, in_amenu, status, submenu) 
VALUES ('modules', 'Moduły', 'fa-cubes', 1, 100, 1, '');
```

**Opcja B - Skrypt PHP:**
```php
include 'tipiadmin/panel/strukture/general/modules/install_menu.php';
```

### Krok 2: Sprawdzenie dostępu
Panel będzie dostępny pod adresem:
`https://twoja-domena.pl/tipiadmin/modules`

## 🎯 Funkcje panelu

### 📋 Lista modułów
- **Zainstalowane moduły**: Podgląd wszystkich zainstalowanych modułów z ich statusem
- **Dostępne moduły**: Widok modułów gotowych do instalacji
- **Informacje systemowe**: Statystyki i dane techniczne

### ⚙️ Zarządzanie modułami
- **Instalacja**: Jednoklkowa instalacja nowych modułów
- **Deinstalacja**: Usuwanie z opcją zachowania/usunięcia danych
- **Aktywacja/Deaktywacja**: Kontrola statusu modułów
- **Informacje szczegółowe**: Kompletne dane o każdym module

### 🔍 Widok szczegółów modułu
- Metadane modułu (autor, wersja, opis)
- Lista funkcji i możliwości
- Struktura bazy danych
- Wymagania systemowe
- Mapowanie URL-i
- Panel akcji

## 💻 Interfejs użytkownika

### Główny widok (index.php)
```
┌─ Zainstalowane moduły ────────────────────────┐
│ Tabela z modułami, statusem i akcjami         │
└───────────────────────────────────────────────┘

┌─ Dostępne moduły ─────────────────────────────┐
│ Karty modułów z opisami i przyciskami         │
│ instalacji                                    │
└───────────────────────────────────────────────┘

┌─ Informacje systemowe ────────────────────────┐
│ Statystyki i dane techniczne                  │
└───────────────────────────────────────────────┘
```

### Widok szczegółów (info.php)
```
┌─ Szczegóły modułu ────────┐ ┌─ Akcje ─────────┐
│ Tabela z metadanymi       │ │ Przyciski akcji │
└───────────────────────────┘ └─────────────────┘

┌─ Funkcje modułu ──────────┐ ┌─ Wymagania ─────┐
│ Lista możliwości          │ │ Wersje PHP, CMS │
└───────────────────────────┘ └─────────────────┘

┌─ Struktura bazy danych ───┐ ┌─ URL-e modułu ──┐
│ Tabele i pola             │ │ Frontend/Admin  │
└───────────────────────────┘ └─────────────────┘
```

## 🔒 Bezpieczeństwo

### Kontrola dostępu
- Wszystkie akcje wymagają uprawnień administratora
- Zabezpieczenie CSRF przez tokeny keyform
- Walidacja parametrów wejściowych

### Potwierdzenia akcji
- Instalacja: Potwierdzenie JavaScript
- Deinstalacja: Podwójne potwierdzenie dla usuwania danych
- Deaktywacja: Sprawdzanie zależności

## 🛠️ Rozszerzenia

### Dodawanie nowych akcji
Edytuj `modules.php` i dodaj nowy case w switch:

```php
case 'nowa_akcja':
    if (isset($parameters[2])) {
        // Logika nowej akcji
        $result = $moduleManager->nowaAkcja($parameters[2]);
        // Obsługa rezultatu
    }
    break;
```

### Niestandardowe widoki
Dodaj nowy plik w katalogu modules/ i zmodyfikuj wywołanie:
```php
include framework::getSwitchSite($parameters[1], ['info', 'nowy_widok']);
```

## 📊 API menedżera modułów

### Dostępne metody
```php
$moduleManager = new TipiModuleManager();

// Skanowanie i lista
$moduleManager->scanAvailableModules();     // Wszystkie dostępne
$moduleManager->getInstalledModules();      // Tylko zainstalowane

// Sprawdzanie statusu
$moduleManager->isModuleInstalled($name);   // Czy zainstalowany
$moduleManager->isModuleActive($name);      // Czy aktywny

// Akcje
$moduleManager->installModule($name);       // Instalacja
$moduleManager->uninstallModule($name);     // Deinstalacja
$moduleManager->activateModule($name);      // Aktywacja
$moduleManager->deactivateModule($name);    // Deaktywacja

// Informacje
$moduleManager->getModuleInfo($name);       // Szczegółowe info
$moduleManager->getErrors();                // Lista błędów
$moduleManager->getSuccess();               // Lista sukcesów
```

## 🐛 Debugowanie

### Logi błędów
Sprawdź pliki:
- `tipiadmin/logs/error.log`
- PHP error log serwera

### Typowe problemy
1. **Brak pozycji menu**: Sprawdź tabelę `typ`
2. **Błąd uprawnień**: Sprawdź uprawnienia do katalogów
3. **Błąd bazy**: Sprawdź konfigurację połączenia

### Testowanie
```php
// Test dostępności menedżera
if (class_exists('TipiModuleManager')) {
    echo "✅ Menedżer modułów dostępny";
} else {
    echo "❌ Brak menedżera modułów";
}

// Test skanowania modułów
$modules = $moduleManager->scanAvailableModules();
echo "Znaleziono " . count($modules) . " modułów";
```

## 📝 Changelog

### v1.0.0 (2025-08-04)
- ✅ Podstawowy panel zarządzania modułami
- ✅ Instalacja/deinstalacja modułów
- ✅ Aktywacja/deaktywacja
- ✅ Widok szczegółów modułów
- ✅ Kontrola zależności
- ✅ Bezpieczne usuwanie danych
