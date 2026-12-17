import os

os.environ.setdefault("QT_QPA_PLATFORM", "offscreen")

from PySide6.QtWidgets import QApplication, QFrame, QScrollArea  # noqa: E402

from descargo.config import Settings  # noqa: E402
from descargo.core.models import MediaInfo, VideoOption  # noqa: E402
from descargo.ui.options_dialog import OptionsDialog  # noqa: E402

_app = QApplication.instance() or QApplication([])


def _info():
    return MediaInfo(url="u", title="Video de prueba", platform="TikTok", uploader="x", duration=23,
                     video_options=[VideoOption(1080, 1080, 30, False, 2_700_000),
                                    VideoOption(720, 720, 30, False, 1_400_000),
                                    VideoOption(576, 576, 30, False, 4_600_000)],
                     audio_abr=128, audio_size=1_000_000, subtitles=[])


def test_action_buttons_pinned_outside_scroll():
    d = OptionsDialog(_info(), Settings.load(), None, premium=False)
    # Botones de acción dentro de la barra fija, no dentro del área con scroll.
    bar = d.findChild(QFrame, "DialogActionBar")
    scroll = d.findChild(QScrollArea, "DialogScroll")
    assert bar is not None and scroll is not None
    assert d.btn_ok.parent() is bar
    # El botón Descargar no está dentro del área desplazable.
    assert scroll.isAncestorOf(d.btn_ok) is False
    d.deleteLater()


def test_dialog_never_taller_than_small_screen():
    d = OptionsDialog(_info(), Settings.load(), None, premium=False)
    # La altura mínima nunca obliga a una ventana más alta que un portátil pequeño.
    assert d.minimumHeight() <= 560
    d.deleteLater()
