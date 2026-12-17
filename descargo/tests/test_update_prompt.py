import os

os.environ.setdefault("QT_QPA_PLATFORM", "offscreen")

from PySide6.QtWidgets import QApplication  # noqa: E402

from descargo.config import Settings  # noqa: E402
from descargo.core.library import Library  # noqa: E402
from descargo.core.updater import AppUpdate  # noqa: E402
from descargo.ui.main_window import MainWindow  # noqa: E402

_app = QApplication.instance() or QApplication([])


def _win(tmp_path):
    s = Settings.load(tmp_path / "s.json")
    w = MainWindow(s, Library(tmp_path / "h.db"))
    w._ask_calls = 0
    w._ask_update = lambda u: setattr(w, "_ask_calls", w._ask_calls + 1)
    w.notify = lambda *a, **k: None
    return w


def test_update_modal_shows_once_per_version(tmp_path):
    w = _win(tmp_path)
    upd = AppUpdate("9.9.9", "notas", "https://x", "https://x/s.exe", "s.exe", "https://x/s.sha")
    w._app_update_found(upd)
    w._app_update_found(upd)          # mismo arranque: no repite
    assert w._ask_calls == 1
    assert w.settings.prompted_app_version == "9.9.9"
    # simular reinicio: una ventana nueva con los mismos ajustes guardados
    w2 = _win(tmp_path)
    w2._app_update_found(upd)
    assert w2._ask_calls == 0          # ya no vuelve a abrir la ventana
    assert not w2.banner.isHidden()    # pero el recordatorio discreto sigue
    for x in (w, w2):
        x.licenses = None
        x.close()


def test_up_to_date_shows_nothing(tmp_path):
    w = _win(tmp_path)
    w._app_update_found(None)
    assert w._ask_calls == 0
    w.close()
