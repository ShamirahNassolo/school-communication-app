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
  "http://10.32.133.166/school%20communication/mobile_teacher_dashboard.php";

type Section =
  | "dashboard"
  | "class"
  | "term"
  | "announcements"
  | "communication"
  | "summary";

type RecordItem = Record<string, unknown>;

type DashboardData = {
  success?: boolean;
  message?: string;
  user?: {
    user_id?: number;
    full_name?: string;
    role?: string;
  };
  teacherClass?: RecordItem | null;
  currentTerm?: RecordItem | null;
  stats?: {
    assignedClass?: number;
    classContacts?: number;
    totalContacts?: number;
    totalAnnouncements?: number;
    totalMessages?: number;
    deliveredMessages?: number;
    queuedMessages?: number;
  };
  classInfo?: RecordItem | null;
  records?: RecordItem[];
};

const NAVY = "#071A36";
const NAVY_LIGHT = "#12345D";
const GOLD = "#D4AF37";
const LIGHT_GOLD = "#F4D76B";
const CREAM = "#FFF9E8";
const WHITE = "#FFFFFF";
const TEXT = "#26364B";
const MUTED = "#748196";
const BORDER = "#E5EAF0";

const sections: {
  key: Section;
  icon: string;
  title: string;
  description: string;
}[] = [
  {
    key: "class",
    icon: "🏫",
    title: "My Class",
    description: "Assigned class and registered class contacts",
  },
  {
    key: "term",
    icon: "📅",
    title: "Current Term",
    description: "Academic year and term dates",
  },
  {
    key: "announcements",
    icon: "📢",
    title: "Announcements",
    description: "Read school announcements and updates",
  },
  {
    key: "communication",
    icon: "💬",
    title: "Communication Activity",
    description: "View messages and their delivery statuses",
  },
  {
    key: "summary",
    icon: "📊",
    title: "Communication Summary",
    description: "Delivered messages, queued messages and contacts",
  },
];

function displayValue(value: unknown): string {
  if (value === null || value === undefined || value === "") {
    return "Not provided";
  }

  if (typeof value === "object") {
    return JSON.stringify(value);
  }

  return String(value);
}

function friendlyLabel(value: string): string {
  return value
    .replace(/_/g, " ")
    .replace(/([a-z])([A-Z])/g, "$1 $2")
    .replace(/\b\w/g, (letter) => letter.toUpperCase());
}

function readableDate(value: unknown): string {
  if (!value) return "Not provided";

  const text = String(value);
  return text.replace("T", " ").replace(".000Z", "");
}

export default function TeacherDashboard() {
  const router = useRouter();

  const params = useLocalSearchParams<{
    user_id?: string;
    full_name?: string;
    role?: string;
  }>();

  const userId = String(params.user_id ?? "");
  const [teacherName, setTeacherName] = useState(
    String(params.full_name ?? "Class Teacher"),
  );
  const [dashboard, setDashboard] = useState<DashboardData | null>(null);
  const [section, setSection] = useState<Section>("dashboard");
  const [records, setRecords] = useState<RecordItem[]>([]);
  const [classInfo, setClassInfo] = useState<RecordItem | null>(null);
  const [loading, setLoading] = useState(true);
  const [sectionLoading, setSectionLoading] = useState(false);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState("");

  const requestData = useCallback(
    async (requestedSection: Section, isRefresh = false) => {
      if (!userId || userId === "undefined" || userId === "null") {
        setError(
          "Your user ID was not received. Please log out and sign in again.",
        );
        setLoading(false);
        setRefreshing(false);
        setSectionLoading(false);
        return;
      }

      if (requestedSection === "dashboard") {
        if (isRefresh) {
          setRefreshing(true);
        } else {
          setLoading(true);
        }
      } else {
        setSectionLoading(true);
      }

      setError("");

      try {
        const response = await fetch(API_URL, {
          method: "POST",
          headers: {
            Accept: "application/json",
            "Content-Type": "application/json",
          },
          body: JSON.stringify({
            user_id: Number(userId),
            section: requestedSection,
          }),
        });

        const result = (await response.json()) as DashboardData;

        if (!response.ok || !result.success) {
          throw new Error(
            result.message || "The teacher information could not be loaded.",
          );
        }

        if (requestedSection === "dashboard") {
          setDashboard(result);
          setTeacherName(
            String(
              result.user?.full_name ?? params.full_name ?? "Class Teacher",
            ),
          );
          setSection("dashboard");
        } else {
          setRecords(Array.isArray(result.records) ? result.records : []);
          setClassInfo(result.classInfo ?? null);
          setSection(requestedSection);
        }
      } catch (err) {
        const message =
          err instanceof Error
            ? err.message
            : "Could not connect to the school system.";

        setError(message);
      } finally {
        setLoading(false);
        setRefreshing(false);
        setSectionLoading(false);
      }
    },
    [userId, params.full_name],
  );

  useEffect(() => {
    void requestData("dashboard");
  }, [requestData]);

  const openSection = (nextSection: Section) => {
    void requestData(nextSection);
  };

  const goBackToDashboard = () => {
    setSection("dashboard");
    setRecords([]);
    setClassInfo(null);
    setError("");
  };

  const logout = () => {
    Alert.alert("Log Out", "Do you want to log out of your account?", [
      { text: "Cancel", style: "cancel" },
      {
        text: "Log Out",
        style: "destructive",
        onPress: () => router.replace("/"),
      },
    ]);
  };

  const stats = dashboard?.stats;

  if (loading) {
    return (
      <View style={styles.loadingScreen}>
        <StatusBar barStyle="light-content" backgroundColor={NAVY} />
        <View style={styles.logoCircle}>
          <Text style={styles.logoText}>PM</Text>
        </View>
        <Text style={styles.loadingTitle}>Precious Moments Schools</Text>
        <ActivityIndicator
          size="large"
          color={GOLD}
          style={styles.loadingSpinner}
        />
        <Text style={styles.loadingText}>
          Loading your teacher dashboard...
        </Text>
      </View>
    );
  }

  return (
    <View style={styles.screen}>
      <StatusBar barStyle="light-content" backgroundColor={NAVY} />

      <ScrollView
        contentContainerStyle={styles.scrollContent}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={() => void requestData("dashboard", true)}
            tintColor={GOLD}
            colors={[NAVY]}
          />
        }
      >
        <View style={styles.header}>
          <View style={styles.brandRow}>
            <View style={styles.logoCircleSmall}>
              <Text style={styles.logoTextSmall}>PM</Text>
            </View>
            <View style={styles.brandTextContainer}>
              <Text style={styles.brandName}>Precious Moments</Text>
              <Text style={styles.brandSubtitle}>SCHOOLS</Text>
            </View>
          </View>

          <View style={styles.headerDivider} />

          <Text style={styles.dashboardTitle}>Class Teacher Dashboard</Text>
          <Text style={styles.headerSubtitle}>
            Your class, school updates and communication
          </Text>

          <View style={styles.profileRow}>
            <View style={styles.avatar}>
              <Text style={styles.avatarText}>
                {(teacherName.trim()[0] || "T").toUpperCase()}
              </Text>
            </View>
            <View style={styles.profileInfo}>
              <Text style={styles.profileName}>{teacherName}</Text>
              <Text style={styles.profileRole}>Class Teacher</Text>
            </View>
            <TouchableOpacity
              style={styles.logoutButton}
              onPress={logout}
              accessibilityLabel="Log out"
            >
              <Text style={styles.logoutText}>Log Out</Text>
            </TouchableOpacity>
          </View>
        </View>

        {error ? (
          <View style={styles.errorBox}>
            <Text style={styles.errorTitle}>Unable to load information</Text>
            <Text style={styles.errorText}>{error}</Text>
            <TouchableOpacity
              style={styles.retryButton}
              onPress={() => {
                if (section === "dashboard") {
                  void requestData("dashboard", true);
                } else {
                  void requestData(section);
                }
              }}
            >
              <Text style={styles.retryButtonText}>Try Again</Text>
            </TouchableOpacity>
          </View>
        ) : null}

        {section === "dashboard" ? (
          <>
            <View style={styles.welcomeCard}>
              <Text style={styles.welcomeEyebrow}>WELCOME BACK</Text>
              <Text style={styles.welcomeTitle}>Hello, {teacherName} 👋</Text>
              <Text style={styles.welcomeDescription}>
                Keep track of your assigned class, read school announcements and
                monitor communication activity in one place.
              </Text>
            </View>

            <Text style={styles.sectionHeading}>Your Overview</Text>
            <Text style={styles.sectionSubheading}>
              A quick look at school communication
            </Text>

            <View style={styles.statsGrid}>
              <StatCard
                icon="🏫"
                label="Assigned Classes"
                value={stats?.assignedClass}
              />
              <StatCard
                icon="👥"
                label="Class Contacts"
                value={stats?.classContacts}
              />
              <StatCard
                icon="📢"
                label="Announcements"
                value={stats?.totalAnnouncements}
              />
              <StatCard
                icon="💬"
                label="Messages"
                value={stats?.totalMessages}
              />
            </View>

            <View style={styles.assignedClassCard}>
              <View style={styles.classCardTop}>
                <Text style={styles.classCardIcon}>🏫</Text>
                <View style={styles.classCardHeading}>
                  <Text style={styles.classCardEyebrow}>MY ASSIGNED CLASS</Text>
                  <Text style={styles.classCardTitle}>
                    {displayValue(dashboard?.teacherClass?.class_name)}
                  </Text>
                </View>
              </View>

              {dashboard?.teacherClass ? (
                <>
                  <Text style={styles.classCardDescription}>
                    {displayValue(dashboard.teacherClass.school_level)}
                    {"  •  Stream "}
                    {displayValue(dashboard.teacherClass.stream)}
                  </Text>
                  <View style={styles.classFactsRow}>
                    <View style={styles.classFact}>
                      <Text style={styles.classFactValue}>
                        {displayValue(dashboard.teacherClass.capacity)}
                      </Text>
                      <Text style={styles.classFactLabel}>Capacity</Text>
                    </View>
                    <View style={styles.classFact}>
                      <Text style={styles.classFactValue}>
                        {stats?.classContacts ?? 0}
                      </Text>
                      <Text style={styles.classFactLabel}>Contacts</Text>
                    </View>
                  </View>
                  <TouchableOpacity
                    style={styles.goldButton}
                    onPress={() => openSection("class")}
                  >
                    <Text style={styles.goldButtonText}>View My Class →</Text>
                  </TouchableOpacity>
                </>
              ) : (
                <Text style={styles.noClassText}>
                  No class is assigned to your account yet. Please contact the
                  administrator to update your class assignment.
                </Text>
              )}
            </View>

            <View style={styles.termCard}>
              <Text style={styles.termEyebrow}>📅 CURRENT ACADEMIC TERM</Text>
              <Text style={styles.termTitle}>
                {displayValue(dashboard?.currentTerm?.term_name)}
              </Text>
              <Text style={styles.termYear}>
                {displayValue(dashboard?.currentTerm?.academic_year)}
              </Text>
              <TouchableOpacity
                style={styles.termLink}
                onPress={() => openSection("term")}
              >
                <Text style={styles.termLinkText}>View term details →</Text>
              </TouchableOpacity>
            </View>

            <Text style={styles.sectionHeading}>Teacher Monitoring Centre</Text>
            <Text style={styles.sectionSubheading}>
              Tap a section to open its actual records
            </Text>

            {sections.map((item) => (
              <TouchableOpacity
                key={item.key}
                style={styles.menuCard}
                onPress={() => openSection(item.key)}
                activeOpacity={0.75}
              >
                <View style={styles.menuIconBox}>
                  <Text style={styles.menuIcon}>{item.icon}</Text>
                </View>
                <View style={styles.menuTextContainer}>
                  <Text style={styles.menuTitle}>{item.title}</Text>
                  <Text style={styles.menuDescription}>{item.description}</Text>
                </View>
                <Text style={styles.menuArrow}>›</Text>
              </TouchableOpacity>
            ))}

            <View style={styles.noticeCard}>
              <Text style={styles.noticeTitle}>👩‍🏫 Teacher Access</Text>
              <Text style={styles.noticeText}>
                This dashboard is for viewing your assigned class and school
                communication records. System administration and management
                functions remain with authorized school staff.
              </Text>
            </View>
          </>
        ) : (
          <View style={styles.detailsSection}>
            <TouchableOpacity
              style={styles.backButton}
              onPress={goBackToDashboard}
            >
              <Text style={styles.backButtonText}>‹ Back to Dashboard</Text>
            </TouchableOpacity>

            <Text style={styles.detailsTitle}>
              {sections.find((item) => item.key === section)?.icon}{" "}
              {sections.find((item) => item.key === section)?.title ??
                "Details"}
            </Text>
            <Text style={styles.detailsSubtitle}>
              Information retrieved from the school database
            </Text>

            {sectionLoading ? (
              <View style={styles.inlineLoading}>
                <ActivityIndicator size="large" color={GOLD} />
                <Text style={styles.inlineLoadingText}>Loading records...</Text>
              </View>
            ) : error ? (
              <View style={styles.emptyCard}>
                <Text style={styles.emptyText}>{error}</Text>
              </View>
            ) : section === "summary" ? (
              <View style={styles.summaryContainer}>
                <SummaryRow
                  label="Assigned Classes"
                  value={stats?.assignedClass}
                />
                <SummaryRow
                  label="Registered Class Contacts"
                  value={stats?.classContacts}
                />
                <SummaryRow
                  label="Total School Contacts"
                  value={stats?.totalContacts}
                />
                <SummaryRow
                  label="School Announcements"
                  value={stats?.totalAnnouncements}
                />
                <SummaryRow
                  label="Total Messages"
                  value={stats?.totalMessages}
                />
                <SummaryRow
                  label="Delivered Messages"
                  value={stats?.deliveredMessages}
                />
                <SummaryRow
                  label="Queued Messages"
                  value={stats?.queuedMessages}
                />
              </View>
            ) : section === "class" && classInfo ? (
              <View style={styles.recordCard}>
                <Text style={styles.recordTitle}>
                  {displayValue(classInfo.class_name)}
                </Text>
                <RecordField
                  label="School Level"
                  value={classInfo.school_level}
                />
                <RecordField label="Stream" value={classInfo.stream} />
                <RecordField
                  label="Class Teacher"
                  value={classInfo.class_teacher}
                />
                <RecordField label="Capacity" value={classInfo.capacity} />
                <RecordField
                  label="Registered Contacts"
                  value={stats?.classContacts}
                />
              </View>
            ) : records.length === 0 ? (
              <View style={styles.emptyCard}>
                <Text style={styles.emptyIcon}>📂</Text>
                <Text style={styles.emptyTitle}>No Records Found</Text>
                <Text style={styles.emptyText}>
                  There are no records available in this section at the moment.
                </Text>
              </View>
            ) : (
              records.map((record, index) => (
                <View
                  key={String(
                    record.announcement_id ??
                      record.message_id ??
                      record.contact_id ??
                      record.term_id ??
                      index,
                  )}
                  style={styles.recordCard}
                >
                  <Text style={styles.recordNumber}>RECORD {index + 1}</Text>
                  <Text style={styles.recordTitle}>
                    {getRecordTitle(record, section)}
                  </Text>

                  {Object.entries(record)
                    .filter(
                      ([key, value]) =>
                        ![
                          "announcement_id",
                          "message_id",
                          "contact_id",
                          "term_id",
                          "class_id",
                          "user_id",
                          "body",
                          "password_hash",
                        ].includes(key) &&
                        value !== null &&
                        value !== undefined &&
                        value !== "",
                    )
                    .map(([key, value]) => (
                      <RecordField
                        key={key}
                        label={friendlyLabel(key)}
                        value={value}
                      />
                    ))}

                  {section === "announcements" && record.body ? (
                    <View style={styles.messageBodyBox}>
                      <Text style={styles.fieldLabel}>Announcement</Text>
                      <Text style={styles.messageBodyText}>
                        {displayValue(record.body)}
                      </Text>
                    </View>
                  ) : null}

                  {section === "communication" && record.body ? (
                    <View style={styles.messageBodyBox}>
                      <Text style={styles.fieldLabel}>Message</Text>
                      <Text style={styles.messageBodyText}>
                        {displayValue(record.body)}
                      </Text>
                    </View>
                  ) : null}
                </View>
              ))
            )}
          </View>
        )}

        <View style={styles.footer}>
          <View style={styles.footerDivider} />
          <Text style={styles.footerName}>PRECIOUS MOMENTS SCHOOLS</Text>
          <Text style={styles.footerText}>
            School Communication Notification System
          </Text>
        </View>
      </ScrollView>
    </View>
  );
}

function StatCard({
  icon,
  label,
  value,
}: {
  icon: string;
  label: string;
  value?: number;
}) {
  return (
    <View style={styles.statCard}>
      <View style={styles.statIconBox}>
        <Text style={styles.statIcon}>{icon}</Text>
      </View>
      <Text style={styles.statValue}>{value ?? "—"}</Text>
      <Text style={styles.statLabel}>{label}</Text>
    </View>
  );
}

function SummaryRow({ label, value }: { label: string; value?: number }) {
  return (
    <View style={styles.summaryRow}>
      <Text style={styles.summaryLabel}>{label}</Text>
      <Text style={styles.summaryValue}>{value ?? 0}</Text>
    </View>
  );
}

function RecordField({ label, value }: { label: string; value: unknown }) {
  return (
    <View style={styles.recordField}>
      <Text style={styles.fieldLabel}>{label}</Text>
      <Text style={styles.fieldValue}>{displayValue(value)}</Text>
    </View>
  );
}

function getRecordTitle(record: RecordItem, section: Section): string {
  const possibleTitles =
    section === "announcements"
      ? ["title", "subject", "announcement_title"]
      : section === "communication"
        ? ["subject", "full_name", "channel"]
        : section === "term"
          ? ["term_name", "academic_year"]
          : ["full_name", "class_name", "name", "title"];

  for (const key of possibleTitles) {
    if (record[key] !== undefined && record[key] !== null) {
      return displayValue(record[key]);
    }
  }

  return "School Record";
}

const styles = StyleSheet.create({
  screen: {
    flex: 1,
    backgroundColor: CREAM,
  },
  scrollContent: {
    paddingBottom: 28,
  },
  loadingScreen: {
    flex: 1,
    backgroundColor: NAVY,
    alignItems: "center",
    justifyContent: "center",
    padding: 25,
  },
  logoCircle: {
    width: 82,
    height: 82,
    borderRadius: 41,
    backgroundColor: GOLD,
    borderWidth: 4,
    borderColor: LIGHT_GOLD,
    alignItems: "center",
    justifyContent: "center",
    marginBottom: 18,
  },
  logoText: {
    color: NAVY,
    fontSize: 27,
    fontWeight: "900",
  },
  loadingTitle: {
    color: LIGHT_GOLD,
    fontSize: 20,
    fontWeight: "800",
    textAlign: "center",
  },
  loadingSpinner: {
    marginTop: 28,
  },
  loadingText: {
    color: "#E1E8F2",
    marginTop: 14,
    fontSize: 13,
  },
  header: {
    backgroundColor: NAVY,
    paddingHorizontal: 21,
    paddingTop: 24,
    paddingBottom: 24,
    borderBottomWidth: 5,
    borderBottomColor: GOLD,
    borderBottomLeftRadius: 22,
    borderBottomRightRadius: 22,
  },
  brandRow: {
    flexDirection: "row",
    alignItems: "center",
  },
  logoCircleSmall: {
    width: 48,
    height: 48,
    borderRadius: 24,
    backgroundColor: GOLD,
    borderWidth: 2,
    borderColor: LIGHT_GOLD,
    alignItems: "center",
    justifyContent: "center",
  },
  logoTextSmall: {
    color: NAVY,
    fontSize: 17,
    fontWeight: "900",
  },
  brandTextContainer: {
    marginLeft: 12,
  },
  brandName: {
    color: LIGHT_GOLD,
    fontSize: 18,
    fontWeight: "900",
  },
  brandSubtitle: {
    color: "#DCE5F2",
    fontSize: 10,
    fontWeight: "700",
    letterSpacing: 3,
    marginTop: 3,
  },
  headerDivider: {
    height: 1,
    backgroundColor: "rgba(212,175,55,0.45)",
    marginTop: 20,
    marginBottom: 19,
  },
  dashboardTitle: {
    color: WHITE,
    fontSize: 24,
    fontWeight: "900",
  },
  headerSubtitle: {
    color: "#D8E2EF",
    fontSize: 12,
    lineHeight: 18,
    marginTop: 7,
  },
  profileRow: {
    flexDirection: "row",
    alignItems: "center",
    marginTop: 22,
  },
  avatar: {
    width: 43,
    height: 43,
    borderRadius: 22,
    backgroundColor: GOLD,
    alignItems: "center",
    justifyContent: "center",
  },
  avatarText: {
    color: NAVY,
    fontWeight: "900",
    fontSize: 18,
  },
  profileInfo: {
    flex: 1,
    marginLeft: 11,
  },
  profileName: {
    color: WHITE,
    fontWeight: "800",
    fontSize: 14,
  },
  profileRole: {
    color: LIGHT_GOLD,
    fontSize: 12,
    marginTop: 4,
  },
  logoutButton: {
    paddingHorizontal: 12,
    paddingVertical: 9,
    borderWidth: 1,
    borderColor: GOLD,
    borderRadius: 9,
  },
  logoutText: {
    color: LIGHT_GOLD,
    fontWeight: "700",
    fontSize: 11,
  },
  welcomeCard: {
    marginHorizontal: 17,
    marginTop: 20,
    padding: 21,
    backgroundColor: NAVY_LIGHT,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: GOLD,
  },
  welcomeEyebrow: {
    color: LIGHT_GOLD,
    fontSize: 10,
    fontWeight: "900",
    letterSpacing: 2,
  },
  welcomeTitle: {
    color: WHITE,
    fontSize: 21,
    fontWeight: "900",
    marginTop: 9,
  },
  welcomeDescription: {
    color: "#E1E8F2",
    fontSize: 13,
    lineHeight: 20,
    marginTop: 10,
  },
  sectionHeading: {
    color: NAVY,
    fontSize: 19,
    fontWeight: "900",
    marginHorizontal: 19,
    marginTop: 26,
  },
  sectionSubheading: {
    color: MUTED,
    fontSize: 12,
    marginHorizontal: 19,
    marginTop: 5,
    marginBottom: 13,
  },
  statsGrid: {
    flexDirection: "row",
    flexWrap: "wrap",
    justifyContent: "space-between",
    paddingHorizontal: 17,
  },
  statCard: {
    width: "48%",
    backgroundColor: WHITE,
    borderRadius: 14,
    padding: 15,
    marginBottom: 12,
    borderTopWidth: 4,
    borderTopColor: GOLD,
    borderWidth: 1,
    borderColor: BORDER,
  },
  statIconBox: {
    width: 39,
    height: 39,
    borderRadius: 10,
    backgroundColor: "#FFF1B9",
    alignItems: "center",
    justifyContent: "center",
  },
  statIcon: {
    fontSize: 19,
  },
  statValue: {
    color: NAVY,
    fontSize: 27,
    fontWeight: "900",
    marginTop: 12,
  },
  statLabel: {
    color: MUTED,
    fontSize: 11,
    lineHeight: 16,
    marginTop: 4,
  },
  assignedClassCard: {
    marginHorizontal: 17,
    marginTop: 9,
    backgroundColor: NAVY,
    borderRadius: 16,
    padding: 19,
    borderWidth: 1,
    borderColor: GOLD,
  },
  classCardTop: {
    flexDirection: "row",
    alignItems: "center",
  },
  classCardIcon: {
    fontSize: 28,
    marginRight: 12,
  },
  classCardHeading: {
    flex: 1,
  },
  classCardEyebrow: {
    color: LIGHT_GOLD,
    fontSize: 10,
    fontWeight: "800",
    letterSpacing: 1,
  },
  classCardTitle: {
    color: WHITE,
    fontSize: 22,
    fontWeight: "900",
    marginTop: 5,
  },
  classCardDescription: {
    color: "#DCE5F2",
    marginTop: 12,
    fontSize: 13,
  },
  classFactsRow: {
    flexDirection: "row",
    marginTop: 19,
    marginBottom: 18,
  },
  classFact: {
    flex: 1,
    backgroundColor: "rgba(255,255,255,0.08)",
    padding: 12,
    borderRadius: 10,
    marginRight: 8,
  },
  classFactValue: {
    color: LIGHT_GOLD,
    fontSize: 18,
    fontWeight: "900",
  },
  classFactLabel: {
    color: "#DCE5F2",
    fontSize: 11,
    marginTop: 5,
  },
  goldButton: {
    backgroundColor: GOLD,
    borderRadius: 10,
    paddingVertical: 13,
    alignItems: "center",
  },
  goldButtonText: {
    color: NAVY,
    fontSize: 13,
    fontWeight: "900",
  },
  noClassText: {
    color: "#E1E8F2",
    lineHeight: 20,
    marginTop: 14,
    fontSize: 13,
  },
  termCard: {
    marginHorizontal: 17,
    marginTop: 14,
    padding: 19,
    backgroundColor: WHITE,
    borderRadius: 15,
    borderWidth: 1,
    borderColor: GOLD,
  },
  termEyebrow: {
    color: "#8D6B00",
    fontSize: 11,
    fontWeight: "900",
  },
  termTitle: {
    color: NAVY,
    fontSize: 23,
    fontWeight: "900",
    marginTop: 13,
  },
  termYear: {
    color: MUTED,
    fontSize: 14,
    marginTop: 5,
  },
  termLink: {
    alignSelf: "flex-start",
    marginTop: 14,
    paddingVertical: 5,
  },
  termLinkText: {
    color: "#8D6B00",
    fontSize: 12,
    fontWeight: "800",
  },
  menuCard: {
    flexDirection: "row",
    alignItems: "center",
    marginHorizontal: 17,
    marginBottom: 10,
    padding: 14,
    backgroundColor: WHITE,
    borderRadius: 13,
    borderWidth: 1,
    borderColor: BORDER,
  },
  menuIconBox: {
    width: 45,
    height: 45,
    borderRadius: 11,
    backgroundColor: "#FFF1B9",
    alignItems: "center",
    justifyContent: "center",
  },
  menuIcon: {
    fontSize: 21,
  },
  menuTextContainer: {
    flex: 1,
    marginLeft: 12,
    marginRight: 7,
  },
  menuTitle: {
    color: NAVY,
    fontSize: 13,
    fontWeight: "900",
  },
  menuDescription: {
    color: MUTED,
    fontSize: 11,
    lineHeight: 16,
    marginTop: 5,
  },
  menuArrow: {
    color: "#A27B00",
    fontSize: 29,
    fontWeight: "400",
  },
  noticeCard: {
    marginHorizontal: 17,
    marginTop: 13,
    padding: 17,
    borderRadius: 13,
    backgroundColor: NAVY,
    borderLeftWidth: 5,
    borderLeftColor: GOLD,
  },
  noticeTitle: {
    color: LIGHT_GOLD,
    fontSize: 14,
    fontWeight: "900",
  },
  noticeText: {
    color: "#DCE5F2",
    fontSize: 12,
    lineHeight: 19,
    marginTop: 9,
  },
  detailsSection: {
    paddingHorizontal: 17,
    paddingTop: 19,
  },
  backButton: {
    alignSelf: "flex-start",
    backgroundColor: NAVY,
    paddingHorizontal: 14,
    paddingVertical: 10,
    borderRadius: 9,
  },
  backButtonText: {
    color: LIGHT_GOLD,
    fontWeight: "800",
    fontSize: 12,
  },
  detailsTitle: {
    color: NAVY,
    fontSize: 22,
    fontWeight: "900",
    marginTop: 21,
  },
  detailsSubtitle: {
    color: MUTED,
    fontSize: 12,
    lineHeight: 18,
    marginTop: 6,
    marginBottom: 17,
  },
  inlineLoading: {
    padding: 30,
    alignItems: "center",
    backgroundColor: WHITE,
    borderRadius: 13,
  },
  inlineLoadingText: {
    color: MUTED,
    marginTop: 12,
    fontSize: 12,
  },
  recordCard: {
    backgroundColor: WHITE,
    padding: 17,
    borderRadius: 13,
    marginBottom: 12,
    borderWidth: 1,
    borderColor: BORDER,
    borderLeftWidth: 4,
    borderLeftColor: GOLD,
  },
  recordNumber: {
    color: "#967200",
    fontSize: 9,
    fontWeight: "900",
    letterSpacing: 1,
  },
  recordTitle: {
    color: NAVY,
    fontSize: 16,
    fontWeight: "900",
    lineHeight: 23,
    marginTop: 6,
    marginBottom: 8,
  },
  recordField: {
    borderTopWidth: 1,
    borderTopColor: "#EDF0F4",
    paddingTop: 9,
    marginTop: 8,
  },
  fieldLabel: {
    color: MUTED,
    fontSize: 10,
    fontWeight: "700",
    marginBottom: 4,
  },
  fieldValue: {
    color: TEXT,
    fontSize: 12,
    lineHeight: 18,
  },
  messageBodyBox: {
    marginTop: 13,
    padding: 12,
    backgroundColor: "#FFF9E8",
    borderRadius: 9,
  },
  messageBodyText: {
    color: TEXT,
    fontSize: 12,
    lineHeight: 19,
    marginTop: 5,
  },
  summaryContainer: {
    backgroundColor: WHITE,
    borderRadius: 13,
    borderWidth: 1,
    borderColor: BORDER,
    paddingHorizontal: 15,
    paddingVertical: 5,
  },
  summaryRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    paddingVertical: 15,
    borderBottomWidth: 1,
    borderBottomColor: "#EDF0F4",
  },
  summaryLabel: {
    flex: 1,
    color: TEXT,
    fontSize: 12,
    marginRight: 10,
  },
  summaryValue: {
    color: NAVY,
    fontSize: 18,
    fontWeight: "900",
  },
  emptyCard: {
    backgroundColor: WHITE,
    borderRadius: 13,
    borderWidth: 1,
    borderColor: BORDER,
    padding: 25,
    alignItems: "center",
  },
  emptyIcon: {
    fontSize: 30,
  },
  emptyTitle: {
    color: NAVY,
    fontSize: 16,
    fontWeight: "900",
    marginTop: 10,
  },
  emptyText: {
    color: MUTED,
    textAlign: "center",
    lineHeight: 19,
    fontSize: 12,
    marginTop: 8,
  },
  errorBox: {
    marginHorizontal: 17,
    marginTop: 16,
    backgroundColor: "#FFF0F0",
    borderColor: "#E8B4B4",
    borderWidth: 1,
    borderRadius: 12,
    padding: 15,
  },
  errorTitle: {
    color: "#9B2525",
    fontWeight: "900",
    fontSize: 14,
  },
  errorText: {
    color: "#7D3434",
    fontSize: 12,
    lineHeight: 18,
    marginTop: 7,
  },
  retryButton: {
    backgroundColor: NAVY,
    paddingVertical: 10,
    paddingHorizontal: 15,
    alignSelf: "flex-start",
    borderRadius: 8,
    marginTop: 12,
  },
  retryButtonText: {
    color: LIGHT_GOLD,
    fontWeight: "800",
    fontSize: 12,
  },
  footer: {
    alignItems: "center",
    paddingHorizontal: 18,
    paddingTop: 25,
    paddingBottom: 8,
  },
  footerDivider: {
    width: 65,
    height: 3,
    backgroundColor: GOLD,
    borderRadius: 2,
    marginBottom: 13,
  },
  footerName: {
    color: NAVY,
    fontSize: 10,
    fontWeight: "900",
    letterSpacing: 1.2,
    textAlign: "center",
  },
  footerText: {
    color: MUTED,
    fontSize: 10,
    textAlign: "center",
    marginTop: 6,
  },
});
