using Microsoft.Web.WebView2.Core;
using System.IO;
using System.Windows;

namespace Store.Pos;

public partial class MainWindow : Window
{
    private readonly bool display;
    private const string Origin = "http://127.0.0.1:5173";
    private MainWindow? audience;

    public MainWindow() : this(Environment.GetCommandLineArgs().Contains("--display")) { }

    private MainWindow(bool displayMode)
    {
        InitializeComponent();
        display = displayMode;
        if (display) Title = "FreshMart · Màn hình khách";
        Loaded += Reconnect;
        Closed += (_, _) => { audience?.Close(); View.Dispose(); };
    }

    private async void Reconnect(object sender, RoutedEventArgs args)
    {
        Retry.Visibility = Visibility.Collapsed;
        try
        {
            if (View.CoreWebView2 == null)
            {
                var path = Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData),
                    "FreshMart", display ? "Display" : "Counter");
                var env = await CoreWebView2Environment.CreateAsync(userDataFolder: path);
                await View.EnsureCoreWebView2Async(env);
                var web = View.CoreWebView2 ?? throw new InvalidOperationException();
                web.Settings.AreDefaultContextMenusEnabled = false;
                web.Settings.AreDevToolsEnabled = false;
                web.Settings.IsPasswordAutosaveEnabled = false;
                web.Settings.IsGeneralAutofillEnabled = false;
                web.NavigationStarting += (_, e) =>
                {
                    if (e.Uri != Origin + (display ? "/pos/display" : "/pos")) e.Cancel = true;
                };
                web.NewWindowRequested += (_, e) =>
                {
                    e.Handled = true;
                    if (display || e.Uri != Origin + "/pos/display") return;
                    if (audience?.IsVisible != true) audience = new MainWindow(true);
                    audience.Show();
                    audience.Activate();
                };
                web.NavigationCompleted += (_, e) =>
                {
                    if (e.IsSuccess && e.HttpStatusCode < 400) Notice.Visibility = Visibility.Collapsed;
                    else Failed();
                };
            }
            View.CoreWebView2!.Navigate(Origin + (display ? "/pos/display" : "/pos"));
        }
        catch (Exception) { Failed(); }
    }

    private void Failed()
    {
        Message.Text = "Chưa thể mở quầy. Kiểm tra máy chủ và WebView2.";
        Notice.Visibility = Retry.Visibility = Visibility.Visible;
    }
}
