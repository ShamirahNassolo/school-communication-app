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
  "http://10.32.133.166/school%20communication/mobile_bursar_dashboard.php";

const NAVY = "#071a33";
const GOLD = "#d4af37";
const LIGHT_GOLD = "#f3d36a";

type RecordItem = Record<string, any>;

type DashboardData = {
  stats: {
    totalCreditsPurchased: number;
    totalCreditsRemaining: number;
    totalSmsCost: number;
    totalMessages: number;
    deliveredMessages: number;
    failedMessages: number;
    queuedMessages: number;
    totalCampaigns: number;
    scheduledCampaigns: number;
  };
  recentCredits: RecordItem[];
  recentMessages: RecordItem[];
};

const money = (amount: number | string) =>
  Number(amount || 0).toLocaleString("en-UG", {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  });

const number = (amount: number | string) =>
  Number(amount || 0).toLocaleString("en-UG");

const display = (value: any) =>
  value === null || value === undefined || String(value).trim() === ""
    ? "Not provided"
    : String(value);

export default function BursarDashboard() {
  const router = useRouter();

  const params = useLocalSearchParams<{
    user_id?: string;
    full_name?: string;
    role?: string;
  }>();

  const userId = String(params.user_id ?? "");
  const fullName = String(params.full_name ?? "Bursar");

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
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify({ user_id: userId }),
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
          throw new Error(
            result.message || "Could not load the Bursar dashboard.",
          );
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

  const openMessages = () => {
    router.push({
      pathname: "/messages",
      params: {
        user_id: userId,
        full_name: fullName,
        role: "Bursar",
      },
    });
  };

  const stats = data?.stats;

  const statCards = [
    {
      icon: "💳",
      title: "SMS Credits Purchased",
      value: number(stats?.totalCreditsPurchased ?? 0),
    },
    {
      icon: "📱",
      title: "SMS Credits Remaining",
      value: number(stats?.totalCreditsRemaining ?? 0),
    },
    {
      icon: "✉️",
      title: "Total Messages",
      value: number(stats?.totalMessages ?? 0),
    },
    {
      icon: "✅",
      title: "Delivered Messages",
      value: number(stats?.deliveredMessages ?? 0),
    },
    {
      icon: "⏳",
      title: "Queued Messages",
      value: number(stats?.queuedMessages ?? 0),
    },
    {
      icon: "⚠️",
      title: "Failed Messages",
      value: number(stats?.failedMessages ?? 0),
    },
    {
      icon: "📋",
      title: "Total Campaigns",
      value: number(stats?.totalCampaigns ?? 0),
    },
    {
      icon: "🗓️",
      title: "Scheduled Campaigns",
      value: number(stats?.scheduledCampaigns ?? 0),
    },
  ];

  if (loading) {
    return (
      <View style={styles.loadingScreen}>
        <StatusBar backgroundColor={NAVY} barStyle="light-content" />
        <ActivityIndicator size="large" color={GOLD} />
        <Text style={styles.loadingText}>Loading Bursar Dashboard...</Text>
      </View>
    );
  }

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
            <Text style={styles.schoolSub}>SCHOOLS • BURSAR</Text>
          </View>

          <TouchableOpacity style={styles.logout} onPress={logout}>
            <Text style={styles.logoutText}>Logout</Text>
          </TouchableOpacity>
        </View>

        <View style={styles.welcome}>
          <Text style={styles.eyebrow}>FINANCIAL MONITORING</Text>
          <Text style={styles.welcomeTitle}>Welcome, {fullName}!</Text>
          <Text style={styles.role}>Bursar</Text>
          <Text style={styles.welcomeBody}>
            Monitor SMS credit purchases, remaining credits, communication costs
            and message activity.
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

        <Text style={styles.heading}>Financial Summary</Text>

        <View style={styles.financialCard}>
          <Text style={styles.financialLabel}>
            Total Amount Paid for SMS Credits
          </Text>
          <Text style={styles.financialAmount}>
            UGX {money(stats?.totalSmsCost ?? 0)}
          </Text>
          <View style={styles.goldDivider} />
          <View style={styles.creditRow}>
            <View style={styles.creditItem}>
              <Text style={styles.creditNumber}>
                {number(stats?.totalCreditsPurchased ?? 0)}
              </Text>
              <Text style={styles.creditLabel}>Credits Purchased</Text>
            </View>
            <View style={styles.creditItem}>
              <Text style={styles.creditNumber}>
                {number(stats?.totalCreditsRemaining ?? 0)}
              </Text>
              <Text style={styles.creditLabel}>Credits Remaining</Text>
            </View>
          </View>
        </View>

        <Text style={styles.heading}>Communication Statistics</Text>

        <View style={styles.statsGrid}>
          {statCards.map((item) => (
            <View key={item.title} style={styles.statCard}>
              <Text style={styles.statIcon}>{item.icon}</Text>
              <Text style={styles.statNumber}>{item.value}</Text>
              <Text style={styles.statLabel}>{item.title}</Text>
            </View>
          ))}
        </View>

        <Text style={styles.heading}>Quick Access</Text>

        <TouchableOpacity style={styles.action} onPress={openMessages}>
          <View style={styles.actionIcon}>
            <Text style={styles.actionEmoji}>✉️</Text>
          </View>
          <View style={styles.actionWords}>
            <Text style={styles.actionTitle}>View Messages</Text>
            <Text style={styles.actionDetail}>
              Review communication records and message activity.
            </Text>
          </View>
          <Text style={styles.arrow}>›</Text>
        </TouchableOpacity>

        <Text style={styles.heading}>Recent SMS Credit History</Text>

        <View style={styles.section}>
          {(data?.recentCredits ?? []).length === 0 ? (
            <Text style={styles.empty}>No SMS credit purchases recorded.</Text>
          ) : (
            data!.recentCredits.map((item, index) => (
              <View key={String(item.credit_id ?? index)} style={styles.record}>
                <View style={styles.recordTop}>
                  <Text style={styles.recordTitle}>
                    {display(item.provider)}
                  </Text>
                  <Text style={styles.recordDate}>
                    {display(item.purchase_date)}
                  </Text>
                </View>

                <Text style={styles.recordDetail}>
                  Purchased: {number(item.units_purchased)} credits
                </Text>
                <Text style={styles.recordDetail}>
                  Remaining: {number(item.units_remaining)} credits
                </Text>
                <Text style={styles.recordCost}>
                  Amount paid: UGX {money(item.amount_paid)}
                </Text>
              </View>
            ))
          )}
        </View>

        <Text style={styles.heading}>Recent Communication Activity</Text>

        <View style={styles.section}>
          {(data?.recentMessages ?? []).length === 0 ? (
            <Text style={styles.empty}>
              No communication records available.
            </Text>
          ) : (
            data!.recentMessages.map((item, index) => {
              const status = String(item.status ?? "Unknown");

              const statusStyle =
                status === "Delivered"
                  ? styles.statusDelivered
                  : status === "Failed"
                    ? styles.statusFailed
                    : status === "Sent"
                      ? styles.statusSent
                      : styles.statusQueued;

              return (
                <View
                  key={String(item.message_id ?? index)}
                  style={styles.record}
                >
                  <View style={styles.recordTop}>
                    <Text style={styles.recordTitle}>
                      Message #{display(item.message_id)}
                    </Text>
                    <View style={[styles.statusBadge, statusStyle]}>
                      <Text style={styles.statusText}>{status}</Text>
                    </View>
                  </View>

                  <Text style={styles.recordDetail}>
                    Channel: {display(item.channel)}
                  </Text>
                  <Text style={styles.recordDetail}>
                    Recipient: {display(item.recipient_address)}
                  </Text>
                  <Text style={styles.recordCost}>
                    Cost: UGX {money(item.cost ?? 0)}
                  </Text>
                  <Text style={styles.recordDate}>
                    Sent: {item.sent_at ? display(item.sent_at) : "Not sent"}
                  </Text>
                </View>
              );
            })
          )}
        </View>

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
    marginTop: 12,
    marginBottom: 12,
  },
  financialCard: {
    backgroundColor: "#fff",
    marginHorizontal: 16,
    padding: 20,
    borderRadius: 14,
    borderTopWidth: 4,
    borderTopColor: GOLD,
    elevation: 2,
  },
  financialLabel: {
    color: "#667085",
    fontSize: 13,
  },
  financialAmount: {
    color: NAVY,
    fontSize: 25,
    fontWeight: "900",
    marginTop: 8,
  },
  goldDivider: {
    height: 1,
    backgroundColor: "#eee2ad",
    marginVertical: 16,
  },
  creditRow: {
    flexDirection: "row",
    gap: 12,
  },
  creditItem: {
    flex: 1,
  },
  creditNumber: {
    color: NAVY,
    fontSize: 19,
    fontWeight: "900",
  },
  creditLabel: {
    color: "#667085",
    fontSize: 11,
    marginTop: 4,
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
    padding: 14,
    elevation: 2,
  },
  statIcon: {
    fontSize: 22,
    marginBottom: 8,
  },
  statNumber: {
    color: NAVY,
    fontSize: 22,
    fontWeight: "900",
  },
  statLabel: {
    color: "#667085",
    fontSize: 11,
    marginTop: 5,
  },
  action: {
    flexDirection: "row",
    alignItems: "center",
    backgroundColor: "#fff",
    marginHorizontal: 16,
    marginBottom: 10,
    padding: 15,
    borderRadius: 12,
    borderLeftWidth: 4,
    borderLeftColor: GOLD,
    elevation: 1,
  },
  actionIcon: {
    width: 44,
    height: 44,
    borderRadius: 10,
    backgroundColor: "#fff5d1",
    alignItems: "center",
    justifyContent: "center",
    marginRight: 12,
  },
  actionEmoji: {
    fontSize: 22,
  },
  actionWords: {
    flex: 1,
  },
  actionTitle: {
    color: NAVY,
    fontWeight: "900",
    fontSize: 14,
  },
  actionDetail: {
    color: "#667085",
    fontSize: 11,
    marginTop: 4,
    lineHeight: 16,
  },
  arrow: {
    color: GOLD,
    fontSize: 28,
    marginLeft: 8,
  },
  section: {
    backgroundColor: "#fff",
    marginHorizontal: 16,
    paddingHorizontal: 15,
    borderRadius: 13,
    elevation: 1,
  },
  record: {
    paddingVertical: 14,
    borderBottomWidth: 1,
    borderBottomColor: "#edf1f5",
  },
  recordTop: {
    flexDirection: "row",
    alignItems: "flex-start",
    justifyContent: "space-between",
    gap: 8,
    marginBottom: 7,
  },
  recordTitle: {
    color: NAVY,
    fontWeight: "800",
    fontSize: 13,
    flex: 1,
  },
  recordDate: {
    color: "#7b8794",
    fontSize: 10,
    marginTop: 4,
  },
  recordDetail: {
    color: "#586779",
    fontSize: 12,
    marginTop: 5,
  },
  recordCost: {
    color: NAVY,
    fontSize: 12,
    fontWeight: "800",
    marginTop: 6,
  },
  statusBadge: {
    paddingHorizontal: 8,
    paddingVertical: 5,
    borderRadius: 20,
  },
  statusDelivered: {
    backgroundColor: "#dff5e7",
  },
  statusFailed: {
    backgroundColor: "#fde3e5",
  },
  statusQueued: {
    backgroundColor: "#fff4cd",
  },
  statusSent: {
    backgroundColor: "#e5effb",
  },
  statusText: {
    color: NAVY,
    fontSize: 10,
    fontWeight: "800",
  },
  empty: {
    color: "#7b8794",
    fontSize: 13,
    paddingVertical: 18,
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
