import { useLocalSearchParams, useRouter } from "expo-router";
import { useCallback, useEffect, useState } from "react";
import {
    ActivityIndicator,
    Alert,
    RefreshControl,
    ScrollView,
    StatusBar,
    StyleSheet,
    Text,
    TouchableOpacity,
    View,
} from "react-native";

const API_URL =
  "http://10.32.133.166/school%20communication/mobile_communication_dashboard.php";

const NAVY = "#071a35";
const GOLD = "#d4af37";
const LIGHT_GOLD = "#f5d76e";

type RecordItem = Record<string, any>;

type DashboardData = {
  stats: {
    activeAnnouncements: number;
    totalAnnouncements: number;
    totalMessages: number;
    deliveredMessages: number;
    queuedMessages: number;
    failedMessages: number;
    totalCampaigns: number;
    scheduledCampaigns: number;
    totalAlerts: number;
    activeAlerts: number;
  };
  recentAnnouncements: RecordItem[];
  recentMessages: RecordItem[];
  recentCampaigns: RecordItem[];
  recentAlerts: RecordItem[];
};

export default function CommunicationDashboard() {
  const router = useRouter();
  const params = useLocalSearchParams<{
    user_id?: string;
    full_name?: string;
    role?: string;
  }>();

  const userId = String(params.user_id ?? "");
  const fullName = String(params.full_name ?? "Communication Officer");

  const [data, setData] = useState<DashboardData | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState("");

  const loadDashboard = useCallback(
    async (refresh = false) => {
      if (!userId) {
        setError("Your login information is missing. Please log in again.");
        setLoading(false);
        setRefreshing(false);
        return;
      }

      if (refresh) {
        setRefreshing(true);
      } else {
        setLoading(true);
      }

      setError("");

      try {
        const response = await fetch(API_URL, {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ user_id: userId }),
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
          throw new Error(result.message || "Could not load the dashboard.");
        }

        setData(result);
      } catch (e: any) {
        setError(
          e?.message ||
            "Cannot connect to the school database. Check XAMPP and your network.",
        );
      } finally {
        setLoading(false);
        setRefreshing(false);
      }
    },
    [userId],
  );

  useEffect(() => {
    loadDashboard();
  }, [loadDashboard]);

  const openPage = (path: string) => {
    router.push({
      pathname: path as any,
      params: {
        user_id: userId,
        full_name: fullName,
        role: "Communication Officer",
      },
    });
  };

  const logout = () => {
    Alert.alert("Log out", "Are you sure you want to log out?", [
      { text: "Cancel", style: "cancel" },
      {
        text: "Log out",
        style: "destructive",
        onPress: () => router.replace("/"),
      },
    ]);
  };

  const value = (key: keyof DashboardData["stats"]) => data?.stats?.[key] ?? 0;

  const textValue = (item: RecordItem, fields: string[]) => {
    for (const field of fields) {
      const v = item?.[field];

      if (v !== null && v !== undefined && String(v).trim() !== "") {
        return String(v);
      }
    }

    return "Not provided";
  };

  const prettyDate = (dateValue: any) => {
    if (!dateValue) return "Date not provided";

    const parsed = new Date(String(dateValue).replace(" ", "T"));

    return Number.isNaN(parsed.getTime())
      ? String(dateValue)
      : parsed.toLocaleString();
  };

  const section = (
    title: string,
    items: RecordItem[],
    idField: string,
    titleFields: string[],
    detailFields: string[],
    thirdFields: string[] = [],
  ) => (
    <View style={styles.section}>
      <Text style={styles.sectionTitle}>{title}</Text>

      {!items || items.length === 0 ? (
        <Text style={styles.empty}>No records available yet.</Text>
      ) : (
        items.map((item, index) => (
          <View key={String(item[idField] ?? index)} style={styles.record}>
            <Text style={styles.recordTitle}>
              {textValue(item, titleFields)}
            </Text>

            <Text style={styles.recordDetail}>
              {textValue(item, detailFields)}
            </Text>

            {thirdFields.length > 0 && (
              <Text style={styles.recordExtra}>
                {textValue(item, thirdFields)}
              </Text>
            )}
          </View>
        ))
      )}
    </View>
  );

  if (loading) {
    return (
      <View style={styles.loadingScreen}>
        <StatusBar backgroundColor={NAVY} barStyle="light-content" />
        <ActivityIndicator size="large" color={GOLD} />
        <Text style={styles.loadingText}>
          Loading Communication Dashboard...
        </Text>
      </View>
    );
  }

  const stats = [
    ["Active Announcements", value("activeAnnouncements")],
    ["Total Announcements", value("totalAnnouncements")],
    ["Total Messages", value("totalMessages")],
    ["Delivered Messages", value("deliveredMessages")],
    ["Queued Messages", value("queuedMessages")],
    ["Failed Messages", value("failedMessages")],
    ["Total Campaigns", value("totalCampaigns")],
    ["Scheduled Campaigns", value("scheduledCampaigns")],
    ["Active Emergency Alerts", value("activeAlerts")],
    ["Total Emergency Alerts", value("totalAlerts")],
  ] as const;

  return (
    <View style={styles.container}>
      <StatusBar backgroundColor={NAVY} barStyle="light-content" />

      <ScrollView
        showsVerticalScrollIndicator={false}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={() => loadDashboard(true)}
            tintColor={NAVY}
          />
        }
      >
        <View style={styles.header}>
          <View style={styles.logo}>
            <Text style={styles.logoText}>PM</Text>
          </View>

          <View style={styles.headerWords}>
            <Text style={styles.schoolName}>PRECIOUS MOMENTS</Text>
            <Text style={styles.schoolSub}>SCHOOLS • COMMUNICATION</Text>
          </View>

          <TouchableOpacity onPress={logout} style={styles.logout}>
            <Text style={styles.logoutText}>Logout</Text>
          </TouchableOpacity>
        </View>

        <View style={styles.welcome}>
          <Text style={styles.eyebrow}>COMMUNICATION MANAGEMENT</Text>

          <Text style={styles.welcomeTitle}>Welcome, {fullName}!</Text>

          <Text style={styles.role}>Communication Officer</Text>

          <Text style={styles.welcomeBody}>
            Manage announcements, monitor message delivery, coordinate campaigns
            and follow emergency alerts.
          </Text>
        </View>

        {error ? (
          <View style={styles.errorBox}>
            <Text style={styles.errorTitle}>Unable to load dashboard</Text>

            <Text style={styles.errorText}>{error}</Text>

            <TouchableOpacity
              style={styles.retryButton}
              onPress={() => loadDashboard()}
            >
              <Text style={styles.retryText}>Try Again</Text>
            </TouchableOpacity>
          </View>
        ) : null}

        <Text style={styles.heading}>Communication Statistics</Text>

        <View style={styles.statsGrid}>
          {stats.map(([label, count]) => (
            <View key={label} style={styles.statCard}>
              <Text style={styles.statNumber}>{count}</Text>
              <Text style={styles.statLabel}>{label}</Text>
            </View>
          ))}
        </View>

        <Text style={styles.heading}>Quick Actions</Text>

        <View style={styles.actions}>
          <TouchableOpacity
            style={styles.action}
            onPress={() => openPage("/announcements")}
          >
            <Text style={styles.actionIcon}>📢</Text>
            <Text style={styles.actionTitle}>Announcements</Text>
            <Text style={styles.actionDetail}>Manage school notices</Text>
          </TouchableOpacity>

          <TouchableOpacity
            style={styles.action}
            onPress={() => openPage("/messages")}
          >
            <Text style={styles.actionIcon}>💬</Text>
            <Text style={styles.actionTitle}>Messages</Text>
            <Text style={styles.actionDetail}>Review communication</Text>
          </TouchableOpacity>

          <TouchableOpacity
            style={styles.action}
            onPress={() => openPage("/campaigns")}
          >
            <Text style={styles.actionIcon}>📣</Text>
            <Text style={styles.actionTitle}>Campaigns</Text>
            <Text style={styles.actionDetail}>View campaign activity</Text>
          </TouchableOpacity>

          <TouchableOpacity
            style={styles.action}
            onPress={() => openPage("/emergency-alerts")}
          >
            <Text style={styles.actionIcon}>🚨</Text>
            <Text style={styles.actionTitle}>Emergency Alerts</Text>
            <Text style={styles.actionDetail}>Monitor urgent alerts</Text>
          </TouchableOpacity>

          <TouchableOpacity
            style={styles.action}
            onPress={() => openPage("/contacts")}
          >
            <Text style={styles.actionIcon}>👥</Text>
            <Text style={styles.actionTitle}>Contacts</Text>
            <Text style={styles.actionDetail}>View recipients</Text>
          </TouchableOpacity>
        </View>

        {section(
          "Recent Announcements",
          data?.recentAnnouncements ?? [],
          "announcement_id",
          ["title"],
          ["audience"],
          ["priority", "publish_date"],
        )}

        {section(
          "Recent Messages",
          data?.recentMessages ?? [],
          "message_id",
          ["full_name", "recipient_address"],
          ["channel", "status"],
          ["queued_at"],
        )}

        {section(
          "Recent Campaigns",
          data?.recentCampaigns ?? [],
          "campaign_id",
          ["campaign_name"],
          ["channel", "status"],
          ["scheduled_time", "total_recipients"],
        )}

        {section(
          "Recent Emergency Alerts",
          data?.recentAlerts ?? [],
          "alert_id",
          ["alert_type"],
          ["message", "is_resolved"],
          ["issued_at", "recipients_count"],
        )}

        <TouchableOpacity
          style={styles.refreshButton}
          onPress={() => loadDashboard(true)}
        >
          <Text style={styles.refreshText}>Refresh Dashboard</Text>
        </TouchableOpacity>

        <Text style={styles.footer}>
          Precious Moments Schools{"\n"}
          School Communication Notification System
        </Text>
      </ScrollView>
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: "#eef3f8",
  },
  loadingScreen: {
    flex: 1,
    backgroundColor: NAVY,
    alignItems: "center",
    justifyContent: "center",
    padding: 24,
  },
  loadingText: {
    color: "#fff",
    marginTop: 14,
  },
  header: {
    backgroundColor: NAVY,
    paddingHorizontal: 16,
    paddingVertical: 18,
    flexDirection: "row",
    alignItems: "center",
  },
  logo: {
    width: 44,
    height: 44,
    borderRadius: 22,
    borderWidth: 2,
    borderColor: LIGHT_GOLD,
    alignItems: "center",
    justifyContent: "center",
    marginRight: 10,
  },
  logoText: {
    color: LIGHT_GOLD,
    fontWeight: "900",
  },
  headerWords: {
    flex: 1,
  },
  schoolName: {
    color: "#fff",
    fontSize: 13,
    fontWeight: "900",
  },
  schoolSub: {
    color: LIGHT_GOLD,
    fontSize: 10,
    marginTop: 4,
  },
  logout: {
    borderWidth: 1,
    borderColor: LIGHT_GOLD,
    borderRadius: 8,
    paddingHorizontal: 10,
    paddingVertical: 8,
  },
  logoutText: {
    color: "#fff",
    fontWeight: "700",
    fontSize: 12,
  },
  welcome: {
    margin: 16,
    padding: 20,
    borderRadius: 16,
    backgroundColor: NAVY,
    borderBottomWidth: 4,
    borderBottomColor: GOLD,
  },
  eyebrow: {
    color: LIGHT_GOLD,
    fontSize: 10,
    fontWeight: "900",
    letterSpacing: 1,
  },
  welcomeTitle: {
    color: "#fff",
    fontSize: 23,
    fontWeight: "900",
    marginTop: 10,
  },
  role: {
    color: LIGHT_GOLD,
    marginTop: 5,
    fontWeight: "700",
  },
  welcomeBody: {
    color: "#dce5ef",
    marginTop: 12,
    lineHeight: 20,
    fontSize: 13,
  },
  heading: {
    color: NAVY,
    fontSize: 18,
    fontWeight: "900",
    marginHorizontal: 16,
    marginTop: 10,
    marginBottom: 12,
  },
  statsGrid: {
    flexDirection: "row",
    flexWrap: "wrap",
    paddingHorizontal: 9,
  },
  statCard: {
    width: "46%",
    marginHorizontal: "2%",
    marginBottom: 12,
    backgroundColor: "#fff",
    borderRadius: 12,
    borderLeftWidth: 4,
    borderLeftColor: GOLD,
    padding: 15,
    elevation: 2,
  },
  statNumber: {
    color: NAVY,
    fontSize: 25,
    fontWeight: "900",
  },
  statLabel: {
    color: "#667085",
    fontSize: 12,
    marginTop: 5,
  },
  actions: {
    flexDirection: "row",
    flexWrap: "wrap",
    paddingHorizontal: 9,
  },
  action: {
    width: "46%",
    marginHorizontal: "2%",
    marginBottom: 12,
    backgroundColor: "#fff",
    borderRadius: 12,
    padding: 15,
    minHeight: 128,
    borderTopWidth: 4,
    borderTopColor: GOLD,
    elevation: 2,
  },
  actionIcon: {
    fontSize: 24,
    marginBottom: 8,
  },
  actionTitle: {
    color: NAVY,
    fontWeight: "900",
    fontSize: 14,
  },
  actionDetail: {
    color: "#667085",
    fontSize: 11,
    marginTop: 5,
  },
  section: {
    backgroundColor: "#fff",
    marginHorizontal: 16,
    marginTop: 12,
    padding: 16,
    borderRadius: 13,
    elevation: 1,
  },
  sectionTitle: {
    color: NAVY,
    fontWeight: "900",
    fontSize: 16,
    marginBottom: 8,
  },
  record: {
    borderTopWidth: 1,
    borderTopColor: "#edf1f5",
    paddingVertical: 11,
  },
  recordTitle: {
    color: NAVY,
    fontWeight: "800",
    fontSize: 13,
  },
  recordDetail: {
    color: "#586779",
    fontSize: 12,
    marginTop: 4,
  },
  recordExtra: {
    color: "#7b8794",
    fontSize: 11,
    marginTop: 4,
  },
  empty: {
    color: "#7b8794",
    fontSize: 13,
    paddingVertical: 8,
  },
  errorBox: {
    backgroundColor: "#fff0ef",
    marginHorizontal: 16,
    marginBottom: 16,
    padding: 15,
    borderRadius: 12,
    borderWidth: 1,
    borderColor: "#efc1bc",
  },
  errorTitle: {
    color: "#9d2922",
    fontWeight: "900",
    fontSize: 15,
  },
  errorText: {
    color: "#702a26",
    fontSize: 12,
    lineHeight: 18,
    marginTop: 6,
  },
  retryButton: {
    backgroundColor: NAVY,
    padding: 11,
    borderRadius: 8,
    alignItems: "center",
    marginTop: 12,
  },
  retryText: {
    color: "#fff",
    fontWeight: "800",
  },
  refreshButton: {
    backgroundColor: NAVY,
    marginHorizontal: 16,
    marginTop: 18,
    padding: 14,
    borderRadius: 10,
    alignItems: "center",
  },
  refreshText: {
    color: "#fff",
    fontSize: 14,
    fontWeight: "800",
  },
  footer: {
    color: "#7b8794",
    textAlign: "center",
    fontSize: 11,
    lineHeight: 18,
    marginVertical: 22,
  },
});
