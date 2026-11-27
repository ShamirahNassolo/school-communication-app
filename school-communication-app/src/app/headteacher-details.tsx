import { useLocalSearchParams, useRouter } from "expo-router";
import { useCallback, useEffect, useState } from "react";
import {
    ActivityIndicator,
    Pressable,
    RefreshControl,
    ScrollView,
    StyleSheet,
    Text,
    View,
} from "react-native";

const API_URL =
  "http://10.32.133.166/school%20communication/mobile_headteacher_details.php";

type RecordItem = Record<string, unknown>;

const NAVY = "#071A35";
const NAVY_LIGHT = "#12345B";
const GOLD = "#D4AF37";
const LIGHT_GOLD = "#F5D76E";
const CREAM = "#FFF9E8";

function readableLabel(key: string) {
  return key
    .replace(/_/g, " ")
    .replace(/\b\w/g, (letter) => letter.toUpperCase());
}

function readableValue(value: unknown) {
  if (value === null || value === undefined || value === "") {
    return "Not provided";
  }

  if (typeof value === "object") {
    return JSON.stringify(value);
  }

  return String(value);
}

function recordTitle(item: RecordItem, section: string) {
  const fields =
    section === "classes"
      ? ["class_name", "name"]
      : section === "communication"
        ? ["full_name", "title", "subject"]
        : section === "contacts"
          ? ["contact_type"]
          : section === "alerts"
            ? ["title", "alert_title", "alert_type", "type", "subject"]
            : ["title", "announcement_title", "name"];

  for (const field of fields) {
    if (item[field] !== undefined && item[field] !== null) {
      return readableValue(item[field]);
    }
  }

  return section === "alerts" ? "Emergency Alert" : "School Record";
}

export default function HeadTeacherDetailsScreen() {
  const router = useRouter();

  const params = useLocalSearchParams<{
    user_id?: string;
    full_name?: string;
    role?: string;
    section?: string;
  }>();

  const userId = String(params.user_id ?? "");
  const fullName = String(params.full_name ?? "Head Teacher");
  const section = String(params.section ?? "announcements").toLowerCase();

  const [title, setTitle] = useState("School Information");
  const [records, setRecords] = useState<RecordItem[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState("");

  const loadRecords = useCallback(async () => {
    try {
      setError("");

      if (!userId || !Number.isFinite(Number(userId))) {
        throw new Error("Your login details are missing. Please log in again.");
      }

      const response = await fetch(API_URL, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          user_id: Number(userId),
          section,
        }),
      });

      const result = await response.json();

      if (!response.ok || !result.success) {
        throw new Error(result.message || "Could not load school information.");
      }

      setTitle(result.title || "School Information");
      setRecords(Array.isArray(result.records) ? result.records : []);
    } catch (err) {
      setError(
        err instanceof Error
          ? err.message
          : "Unable to connect to the school system.",
      );
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, [userId, section]);

  useEffect(() => {
    loadRecords();
  }, [loadRecords]);

  const goBack = () => {
    router.replace({
      pathname: "/headteacher-dashboard",
      params: {
        user_id: userId,
        full_name: fullName,
        role: "Head Teacher",
      },
    });
  };

  const hiddenKeys = [
    "announcement_id",
    "message_id",
    "class_id",
    "contact_id",
    "user_id",
    "id",
  ];

  return (
    <View style={styles.screen}>
      <View style={styles.header}>
        <Text style={styles.schoolName}>PRECIOUS MOMENTS SCHOOLS</Text>
        <Text style={styles.role}>HEAD TEACHER • MONITORING</Text>
        <Text style={styles.heading}>{title}</Text>
        <Text style={styles.subheading}>
          Review school information and communication records.
        </Text>
      </View>

      <ScrollView
        contentContainerStyle={styles.content}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={() => {
              setRefreshing(true);
              loadRecords();
            }}
            tintColor={GOLD}
          />
        }
      >
        {loading ? (
          <View style={styles.messageBox}>
            <ActivityIndicator size="large" color={GOLD} />
            <Text style={styles.messageText}>Loading school records...</Text>
          </View>
        ) : error ? (
          <View style={styles.messageBox}>
            <Text style={styles.errorTitle}>Unable to load records</Text>
            <Text style={styles.messageText}>{error}</Text>
            <Pressable style={styles.primaryButton} onPress={loadRecords}>
              <Text style={styles.primaryButtonText}>Try Again</Text>
            </Pressable>
          </View>
        ) : records.length === 0 ? (
          <View style={styles.messageBox}>
            <Text style={styles.emptyTitle}>No records available</Text>
            <Text style={styles.messageText}>
              There is currently no information recorded in this section.
            </Text>
          </View>
        ) : (
          <>
            <View style={styles.countBar}>
              <Text style={styles.countLabel}>Records available</Text>
              <Text style={styles.countNumber}>{records.length}</Text>
            </View>

            {records.map((item, index) => {
              const excluded = [
                ...hiddenKeys,
                "body",
                "message_body",
                "description",
              ];

              const detailEntries = Object.entries(item).filter(
                ([key, value]) =>
                  !excluded.includes(key.toLowerCase()) &&
                  value !== null &&
                  value !== "",
              );

              const body = item.body ?? item.message_body ?? item.description;

              return (
                <View
                  key={`${section}-${String(
                    item.announcement_id ??
                      item.message_id ??
                      item.class_id ??
                      item.alert_id ??
                      index,
                  )}`}
                  style={styles.recordCard}
                >
                  <View style={styles.cardTop}>
                    <View style={styles.goldMark} />
                    <Text style={styles.recordTitle}>
                      {recordTitle(item, section)}
                    </Text>
                  </View>

                  {body !== undefined && body !== null && body !== "" && (
                    <Text style={styles.bodyText}>{readableValue(body)}</Text>
                  )}

                  {detailEntries.map(([key, value]) => (
                    <View key={key} style={styles.detailRow}>
                      <Text style={styles.detailLabel}>
                        {readableLabel(key)}
                      </Text>
                      <Text style={styles.detailValue}>
                        {readableValue(value)}
                      </Text>
                    </View>
                  ))}
                </View>
              );
            })}
          </>
        )}

        <Pressable style={styles.backButton} onPress={goBack}>
          <Text style={styles.backButtonText}>
            ← Back to Head Teacher Dashboard
          </Text>
        </Pressable>

        <Text style={styles.footer}>{fullName} • Monitoring access only</Text>
      </ScrollView>
    </View>
  );
}

const styles = StyleSheet.create({
  screen: {
    flex: 1,
    backgroundColor: "#E8EDF4",
  },
  header: {
    backgroundColor: NAVY,
    paddingTop: 54,
    paddingHorizontal: 22,
    paddingBottom: 24,
    borderBottomWidth: 4,
    borderBottomColor: GOLD,
  },
  schoolName: {
    color: LIGHT_GOLD,
    fontSize: 12,
    fontWeight: "800",
    letterSpacing: 1.2,
  },
  role: {
    color: "#DCE5EF",
    fontSize: 10,
    marginTop: 7,
    letterSpacing: 0.7,
  },
  heading: {
    color: "#FFFFFF",
    fontSize: 25,
    fontWeight: "800",
    marginTop: 18,
  },
  subheading: {
    color: "#DCE5EF",
    fontSize: 13,
    lineHeight: 19,
    marginTop: 7,
  },
  content: {
    padding: 16,
    paddingBottom: 35,
  },
  countBar: {
    backgroundColor: CREAM,
    borderColor: "#E5D58C",
    borderWidth: 1,
    borderRadius: 12,
    padding: 15,
    marginBottom: 13,
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
  },
  countLabel: {
    color: NAVY,
    fontWeight: "700",
    fontSize: 14,
  },
  countNumber: {
    color: NAVY,
    backgroundColor: LIGHT_GOLD,
    overflow: "hidden",
    borderRadius: 8,
    paddingHorizontal: 12,
    paddingVertical: 5,
    fontWeight: "900",
  },
  recordCard: {
    backgroundColor: "#FFFFFF",
    borderRadius: 13,
    borderWidth: 1,
    borderColor: "#DCE4ED",
    padding: 16,
    marginBottom: 13,
    borderLeftWidth: 4,
    borderLeftColor: GOLD,
  },
  cardTop: {
    flexDirection: "row",
    alignItems: "center",
    marginBottom: 11,
  },
  goldMark: {
    width: 8,
    height: 25,
    borderRadius: 4,
    backgroundColor: GOLD,
    marginRight: 10,
  },
  recordTitle: {
    flex: 1,
    color: NAVY,
    fontSize: 16,
    fontWeight: "800",
  },
  bodyText: {
    color: "#475467",
    fontSize: 14,
    lineHeight: 21,
    marginBottom: 12,
  },
  detailRow: {
    borderTopWidth: 1,
    borderTopColor: "#EDF1F5",
    paddingVertical: 9,
  },
  detailLabel: {
    color: "#667085",
    fontSize: 11,
    fontWeight: "700",
    marginBottom: 4,
  },
  detailValue: {
    color: NAVY_LIGHT,
    fontSize: 13,
    lineHeight: 19,
  },
  messageBox: {
    backgroundColor: "#FFFFFF",
    borderRadius: 13,
    padding: 24,
    alignItems: "center",
    marginTop: 12,
    borderWidth: 1,
    borderColor: "#DCE4ED",
  },
  messageText: {
    color: "#667085",
    textAlign: "center",
    lineHeight: 20,
    marginTop: 10,
  },
  errorTitle: {
    color: "#A61B1B",
    fontWeight: "800",
    fontSize: 16,
  },
  emptyTitle: {
    color: NAVY,
    fontWeight: "800",
    fontSize: 16,
  },
  primaryButton: {
    backgroundColor: NAVY,
    paddingVertical: 12,
    paddingHorizontal: 22,
    borderRadius: 9,
    marginTop: 16,
  },
  primaryButtonText: {
    color: LIGHT_GOLD,
    fontWeight: "800",
  },
  backButton: {
    backgroundColor: NAVY,
    padding: 15,
    borderRadius: 11,
    alignItems: "center",
    marginTop: 12,
  },
  backButtonText: {
    color: LIGHT_GOLD,
    fontSize: 13,
    fontWeight: "800",
  },
  footer: {
    textAlign: "center",
    color: "#667085",
    fontSize: 11,
    marginTop: 20,
  },
});
