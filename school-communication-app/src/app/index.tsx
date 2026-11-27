import { useRouter } from "expo-router";
import { useState } from "react";
import {
    ActivityIndicator,
    Alert,
    KeyboardAvoidingView,
    Platform,
    Pressable,
    SafeAreaView,
    ScrollView,
    StyleSheet,
    Text,
    TextInput,
    View,
} from "react-native";

const API_URL = "http://10.32.133.166/school%20communication/mobile_login.php";

type DashboardPath =
  | "/dashboard"
  | "/headteacher-dashboard"
  | "/communication-dashboard"
  | "/bursar-dashboard"
  | "/teacher-dashboard";

export default function LoginScreen() {
  const router = useRouter();

  const [username, setUsername] = useState("");
  const [password, setPassword] = useState("");
  const [showPassword, setShowPassword] = useState(false);
  const [loading, setLoading] = useState(false);

  const handleLogin = async () => {
    if (username.trim() === "" || password === "") {
      Alert.alert(
        "Missing Information",
        "Please enter both your username and password.",
      );
      return;
    }

    setLoading(true);

    try {
      const response = await fetch(API_URL, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          username: username.trim(),
          password,
        }),
      });

      const data = await response.json();

      if (!response.ok || !data.success || !data.user) {
        Alert.alert(
          "Login Failed",
          data.message || "Please check your username and password.",
        );
        return;
      }

      const user = data.user;
      const userId = String(user.user_id ?? "");
      const fullName = String(user.full_name || user.username || "User");
      const role = String(user.role || "").trim();
      const normalizedRole = role.toLowerCase();

      let destination: DashboardPath;

      if (normalizedRole === "administrator") {
        destination = "/dashboard";
      } else if (normalizedRole === "head teacher") {
        destination = "/headteacher-dashboard";
      } else if (normalizedRole === "communication officer") {
        destination = "/communication-dashboard";
      } else if (normalizedRole === "bursar") {
        destination = "/bursar-dashboard";
      } else if (normalizedRole === "class teacher") {
        destination = "/teacher-dashboard";
      } else {
        Alert.alert(
          "Access Not Configured",
          `The role "${role}" is not recognised by this mobile app. Please contact the Administrator.`,
        );
        return;
      }

      if (!userId || userId === "undefined") {
        Alert.alert(
          "Login Error",
          "The login response did not include a valid user ID. Please check mobile_login.php.",
        );
        return;
      }

      router.replace({
        pathname: destination,
        params: {
          user_id: userId,
          full_name: fullName,
          role,
        },
      });
    } catch (error) {
      Alert.alert(
        "Connection Error",
        "Unable to connect to the school system. Check that Apache and MySQL are running in XAMPP and your phone is connected to the computer's hotspot.",
      );

      console.log("Login error:", error);
    } finally {
      setLoading(false);
    }
  };

  return (
    <SafeAreaView style={styles.safeArea}>
      <KeyboardAvoidingView
        style={styles.keyboardView}
        behavior={Platform.OS === "ios" ? "padding" : undefined}
      >
        <ScrollView
          contentContainerStyle={styles.scrollContainer}
          keyboardShouldPersistTaps="handled"
        >
          <View style={styles.container}>
            <View style={styles.brandSection}>
              <View style={styles.badgeOuter}>
                <View style={styles.badge}>
                  <Text style={styles.badgeText}>PM</Text>
                </View>
              </View>

              <Text style={styles.schoolName}>Precious Moments</Text>
              <Text style={styles.schoolLabel}>SCHOOLS</Text>
              <View style={styles.goldLine} />

              <Text style={styles.systemText}>
                SCHOOL COMMUNICATION &amp; NOTIFICATION SYSTEM
              </Text>
            </View>

            <View style={styles.loginCard}>
              <Text style={styles.welcomeTitle}>Welcome Back!</Text>
              <Text style={styles.subtitle}>
                Sign in to access your school account.
              </Text>

              <View style={styles.inputGroup}>
                <Text style={styles.label}>Username</Text>
                <TextInput
                  style={styles.input}
                  placeholder="Enter your username"
                  placeholderTextColor="#8A96A3"
                  value={username}
                  onChangeText={setUsername}
                  autoCapitalize="none"
                  autoCorrect={false}
                  editable={!loading}
                />
              </View>

              <View style={styles.inputGroup}>
                <Text style={styles.label}>Password</Text>

                <View style={styles.passwordContainer}>
                  <TextInput
                    style={styles.passwordInput}
                    placeholder="Enter your password"
                    placeholderTextColor="#8A96A3"
                    value={password}
                    onChangeText={setPassword}
                    secureTextEntry={!showPassword}
                    autoCapitalize="none"
                    autoCorrect={false}
                    editable={!loading}
                  />

                  <Pressable
                    style={styles.showButton}
                    onPress={() => setShowPassword(!showPassword)}
                    disabled={loading}
                    accessibilityRole="button"
                    accessibilityLabel={
                      showPassword ? "Hide password" : "Show password"
                    }
                  >
                    <Text style={styles.showText}>
                      {showPassword ? "HIDE" : "SHOW"}
                    </Text>
                  </Pressable>
                </View>
              </View>

              <Pressable
                style={({ pressed }) => [
                  styles.loginButton,
                  pressed && styles.loginButtonPressed,
                  loading && styles.loginButtonDisabled,
                ]}
                onPress={handleLogin}
                disabled={loading}
                accessibilityRole="button"
              >
                {loading ? (
                  <View style={styles.loadingContainer}>
                    <ActivityIndicator size="small" color="#FFFFFF" />
                    <Text style={styles.loginButtonText}>Signing in...</Text>
                  </View>
                ) : (
                  <Text style={styles.loginButtonText}>Login to System →</Text>
                )}
              </Pressable>

              <View style={styles.securityBox}>
                <Text style={styles.securityIcon}>🔒</Text>
                <Text style={styles.securityText}>
                  Your account information is protected. Please do not share
                  your password with others.
                </Text>
              </View>
            </View>

            <Text style={styles.footerText}>Precious Moments Schools</Text>
            <Text style={styles.footerSubText}>
              School Communication System
            </Text>
          </View>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safeArea: {
    flex: 1,
    backgroundColor: "#102A43",
  },
  keyboardView: {
    flex: 1,
  },
  scrollContainer: {
    flexGrow: 1,
  },
  container: {
    flex: 1,
    paddingHorizontal: 22,
    paddingVertical: 30,
    backgroundColor: "#102A43",
  },
  brandSection: {
    alignItems: "center",
    marginBottom: 25,
  },
  badgeOuter: {
    width: 92,
    height: 92,
    borderRadius: 46,
    borderWidth: 3,
    borderColor: "#E7C85C",
    alignItems: "center",
    justifyContent: "center",
    marginBottom: 15,
  },
  badge: {
    width: 78,
    height: 78,
    borderRadius: 39,
    backgroundColor: "#D4A72C",
    alignItems: "center",
    justifyContent: "center",
  },
  badgeText: {
    color: "#102A43",
    fontSize: 26,
    fontWeight: "900",
    letterSpacing: 1,
  },
  schoolName: {
    color: "#FFFFFF",
    fontSize: 28,
    fontWeight: "800",
    textAlign: "center",
  },
  schoolLabel: {
    color: "#E7C85C",
    fontSize: 16,
    fontWeight: "800",
    letterSpacing: 5,
    marginTop: 3,
  },
  goldLine: {
    width: 65,
    height: 3,
    backgroundColor: "#D4A72C",
    marginTop: 14,
    marginBottom: 10,
    borderRadius: 3,
  },
  systemText: {
    color: "#DCE5EE",
    fontSize: 10,
    fontWeight: "700",
    letterSpacing: 1.2,
    textAlign: "center",
  },
  loginCard: {
    backgroundColor: "#F7F3EA",
    borderRadius: 22,
    padding: 24,
    shadowColor: "#000000",
    shadowOffset: { width: 0, height: 10 },
    shadowOpacity: 0.2,
    shadowRadius: 18,
    elevation: 8,
  },
  welcomeTitle: {
    color: "#102A43",
    fontSize: 27,
    fontWeight: "800",
    marginBottom: 6,
  },
  subtitle: {
    color: "#667085",
    fontSize: 14,
    marginBottom: 25,
  },
  inputGroup: {
    marginBottom: 19,
  },
  label: {
    color: "#102A43",
    fontSize: 14,
    fontWeight: "700",
    marginBottom: 8,
  },
  input: {
    height: 52,
    backgroundColor: "#FFFFFF",
    borderWidth: 1,
    borderColor: "#D7DEE7",
    borderRadius: 11,
    paddingHorizontal: 15,
    color: "#102A43",
    fontSize: 15,
  },
  passwordContainer: {
    height: 52,
    backgroundColor: "#FFFFFF",
    borderWidth: 1,
    borderColor: "#D7DEE7",
    borderRadius: 11,
    flexDirection: "row",
    alignItems: "center",
  },
  passwordInput: {
    flex: 1,
    height: "100%",
    paddingHorizontal: 15,
    color: "#102A43",
    fontSize: 15,
  },
  showButton: {
    paddingHorizontal: 14,
    paddingVertical: 10,
  },
  showText: {
    color: "#102A43",
    fontSize: 12,
    fontWeight: "800",
  },
  loginButton: {
    height: 54,
    backgroundColor: "#102A43",
    borderRadius: 11,
    alignItems: "center",
    justifyContent: "center",
    marginTop: 4,
  },
  loginButtonPressed: {
    backgroundColor: "#D4A72C",
  },
  loginButtonDisabled: {
    opacity: 0.7,
  },
  loginButtonText: {
    color: "#FFFFFF",
    fontSize: 16,
    fontWeight: "800",
  },
  loadingContainer: {
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
  },
  securityBox: {
    marginTop: 22,
    backgroundColor: "#FFFFFF",
    borderRadius: 10,
    padding: 13,
    flexDirection: "row",
    alignItems: "center",
  },
  securityIcon: {
    fontSize: 17,
    marginRight: 9,
  },
  securityText: {
    flex: 1,
    color: "#667085",
    fontSize: 11,
    lineHeight: 17,
  },
  footerText: {
    color: "#E7C85C",
    fontSize: 12,
    fontWeight: "700",
    textAlign: "center",
    marginTop: 22,
  },
  footerSubText: {
    color: "#AFC0D0",
    fontSize: 10,
    textAlign: "center",
    marginTop: 4,
  },
});
